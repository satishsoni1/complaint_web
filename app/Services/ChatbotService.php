<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintTimeline;
use App\Models\Division;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatbotService
{
    private const MODEL = 'llama-3.3-70b-versatile';

    private const MAX_TOOL_ROUNDS = 4;

    public function __construct(
        private ComplaintService $complaintService,
        private NotificationService $notificationService,
    ) {}

    private function key(): ?string
    {
        return config('services.groq.key');
    }

    private function baseUrl(): string
    {
        return config('services.groq.base_url', 'https://api.groq.com/openai/v1');
    }

    /**
     * Run one turn of the citizen-complaint chatbot: sends the conversation
     * (plus a system prompt describing the divisions/categories catalog and
     * the tools it can call) to Groq, executes any tool calls the model
     * makes (tracking or filing a complaint), and returns the final reply.
     */
    public function chat(User $user, array $messages): array
    {
        if (! $this->key()) {
            return [
                'reply' => "This chatbot isn't configured yet — an administrator needs to set GROQ_API_KEY on the server.\n"
                    ."हा चॅटबॉट अद्याप कॉन्फिगर केलेला नाही — प्रशासकाने सर्व्हरवर GROQ_API_KEY सेट करणे आवश्यक आहे.",
                'complaint' => null,
            ];
        }

        if (! Setting::get('ai_features_enabled', true)) {
            return [
                'reply' => "The chat assistant is temporarily disabled. Please use the Track / File Complaint screens instead.\n"
                    .'सध्या चॅट सहाय्यक बंद आहे. कृपया ट्रॅक / तक्रार नोंदवा स्क्रीन वापरा.',
                'complaint' => null,
            ];
        }

        $divisions = Division::with('categories')->where('is_active', true)->get();
        $chatMessages = [
            ['role' => 'system', 'content' => $this->systemPrompt($divisions)],
            ...array_map(fn ($m) => ['role' => $m['role'], 'content' => $m['content']], $messages),
        ];

        $complaintResult = null;

        try {
            for ($round = 0; $round < self::MAX_TOOL_ROUNDS; $round++) {
                $response = Http::withToken($this->key())
                    ->timeout(25)
                    ->post("{$this->baseUrl()}/chat/completions", [
                        'model' => self::MODEL,
                        'temperature' => 0.4,
                        'messages' => $chatMessages,
                        'tools' => $this->toolDefinitions(),
                        'tool_choice' => 'auto',
                    ]);

                if (! $response->successful()) {
                    Log::warning('ChatbotService::chat failed', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);

                    return ['reply' => $this->genericErrorReply(), 'complaint' => $complaintResult];
                }

                $message = data_get($response->json(), 'choices.0.message');
                if (! is_array($message)) {
                    return ['reply' => $this->genericErrorReply(), 'complaint' => $complaintResult];
                }

                $chatMessages[] = $message;
                $toolCalls = $message['tool_calls'] ?? null;

                if (! $toolCalls) {
                    return [
                        'reply' => trim((string) ($message['content'] ?? '')) ?: $this->genericErrorReply(),
                        'complaint' => $complaintResult,
                    ];
                }

                foreach ($toolCalls as $call) {
                    $name = data_get($call, 'function.name');
                    $args = json_decode(data_get($call, 'function.arguments', '{}'), true);
                    $args = is_array($args) ? $args : [];

                    $result = match ($name) {
                        'track_complaint' => $this->toolTrackComplaint($user, $args),
                        'submit_complaint' => $this->toolSubmitComplaint($user, $args, $divisions),
                        default => ['error' => 'Unknown tool'],
                    };

                    if (in_array($name, ['track_complaint', 'submit_complaint'], true) && ! isset($result['error'])) {
                        $complaintResult = $result;
                    }

                    $chatMessages[] = [
                        'role' => 'tool',
                        'tool_call_id' => data_get($call, 'id'),
                        'content' => json_encode($result),
                    ];
                }
            }

            return ['reply' => $this->genericErrorReply(), 'complaint' => $complaintResult];
        } catch (\Throwable $e) {
            Log::warning('ChatbotService::chat exception', ['error' => $e->getMessage()]);

            return ['reply' => $this->genericErrorReply(), 'complaint' => $complaintResult];
        }
    }

    private function genericErrorReply(): string
    {
        return "Sorry, I'm having trouble reaching the assistant right now. Please try again in a moment.\n"
            .'क्षमस्व, सध्या सहाय्यकाशी संपर्क होत नाही. कृपया थोड्या वेळाने पुन्हा प्रयत्न करा.';
    }

    private function systemPrompt(\Illuminate\Support\Collection $divisions): string
    {
        $catalog = $divisions->map(function ($division) {
            $categories = $division->categories->map(fn ($c) => "    - category_id={$c->id}: {$c->name}")->implode("\n");

            return "  division_id={$division->id}: {$division->name}\n{$categories}";
        })->implode("\n");

        return "You are 'Nagar Mitra', a helpful multilingual assistant for a municipal citizen-complaint app. "
            ."Citizens may write in English, Hindi, Marathi, or any other language — always reply in the SAME language "
            ."as the citizen's latest message. Keep replies short, warm, and simple.\n\n"
            ."You can help with two things:\n"
            ."1. Tracking an existing complaint: ask for the complaint number if not given, then call track_complaint.\n"
            ."2. Filing a new complaint: have a short conversation to gather what happened, where (a location/landmark), "
            ."and pick the single best matching division_id and category_id from the catalog below. Once you have "
            ."enough information, call submit_complaint. Do not invent details the citizen did not mention.\n\n"
            ."Available divisions and categories:\n{$catalog}\n\n"
            .'After a tool result comes back, explain it to the citizen in plain conversational language (do not show raw JSON).';
    }

    private function toolDefinitions(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'track_complaint',
                    'description' => 'Look up the current status and latest update of an existing complaint by its complaint number.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'complaint_no' => [
                                'type' => 'string',
                                'description' => 'The complaint number, e.g. CMP202500001',
                            ],
                        ],
                        'required' => ['complaint_no'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'submit_complaint',
                    'description' => 'File a new municipal complaint on behalf of the citizen once enough details are gathered.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'division_id' => ['type' => 'integer', 'description' => 'Best matching division_id from the catalog'],
                            'category_id' => ['type' => 'integer', 'description' => 'Best matching category_id from the catalog'],
                            'description' => ['type' => 'string', 'description' => "A clear summary of the citizen's issue, in the citizen's own language"],
                            'location' => ['type' => 'string', 'description' => 'Address or landmark where the issue is located'],
                            'ward_no' => ['type' => 'string', 'description' => 'Ward number, if the citizen mentioned one'],
                        ],
                        'required' => ['division_id', 'category_id', 'description', 'location'],
                    ],
                ],
            ],
        ];
    }

    private function toolTrackComplaint(User $user, array $args): array
    {
        $complaintNo = trim((string) ($args['complaint_no'] ?? ''));
        if ($complaintNo === '') {
            return ['error' => 'complaint_no was not provided'];
        }

        $complaint = Complaint::with(['division', 'category', 'timelines' => fn ($q) => $q->latest()])
            ->where('complaint_no', $complaintNo)
            ->first();

        if (! $complaint) {
            return ['error' => "No complaint found with number {$complaintNo}"];
        }

        return [
            'id' => $complaint->id,
            'complaint_no' => $complaint->complaint_no,
            'status' => $complaint->status,
            'description' => $complaint->description,
            'location' => $complaint->location,
            'division' => $complaint->division?->name,
            'category' => $complaint->category?->name,
            'is_overdue' => $complaint->is_overdue,
            'created_at' => $complaint->created_at?->toDateString(),
            'latest_update' => optional($complaint->timelines->first())->title,
        ];
    }

    private function toolSubmitComplaint(User $user, array $args, \Illuminate\Support\Collection $divisions): array
    {
        $divisionId = isset($args['division_id']) ? (int) $args['division_id'] : null;
        $categoryId = isset($args['category_id']) ? (int) $args['category_id'] : null;
        $description = trim((string) ($args['description'] ?? ''));
        $location = trim((string) ($args['location'] ?? ''));
        $wardNo = isset($args['ward_no']) ? trim((string) $args['ward_no']) : null;

        if (strlen($description) < 10) {
            return ['error' => 'description is too short, ask the citizen for a bit more detail'];
        }
        if ($location === '') {
            return ['error' => 'location is required, ask the citizen where the issue is'];
        }

        $division = $divisions->firstWhere('id', $divisionId);
        if (! $division) {
            return ['error' => 'division_id does not match any division in the catalog'];
        }

        $category = $division->categories->firstWhere('id', $categoryId);
        if (! $category) {
            return ['error' => 'category_id does not match any category under that division'];
        }

        $complaint = DB::transaction(function () use ($user, $divisionId, $categoryId, $description, $location, $wardNo, $category) {
            $complaint = Complaint::create([
                'user_id' => $user->id,
                'division_id' => $divisionId,
                'category_id' => $categoryId,
                'description' => $description,
                'location' => $location,
                'ward_no' => $wardNo ?: $user->ward_no,
                'status' => 'pending',
                'priority' => $category->priority_label,
                'due_at' => now()->addHours($category->sla_hours),
            ]);

            ComplaintTimeline::create([
                'complaint_id' => $complaint->id,
                'created_by' => $user->id,
                'title' => 'Complaint Registered',
                'title_mr' => 'तक्रार नोंदवली',
                'description' => 'Filed via the chat assistant.',
                'description_mr' => 'चॅट सहाय्यकाद्वारे नोंदवली.',
                'status' => 'pending',
                'actor_type' => 'citizen',
            ]);

            return $complaint;
        });

        $this->complaintService->autoAssign($complaint);
        $this->notificationService->sendComplaintRegistered($complaint);

        return [
            'id' => $complaint->id,
            'complaint_no' => $complaint->complaint_no,
            'status' => $complaint->status,
            'description' => $complaint->description,
            'location' => $complaint->location,
            'division' => $division->name,
            'category' => $category->name,
        ];
    }
}
