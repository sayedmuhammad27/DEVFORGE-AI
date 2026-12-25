<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\AgentMessage;
use App\Models\OfficeMeeting;
use App\Models\Project;
use App\Models\TelegramMessage;
use App\Services\OfficeActivityService;
use App\Services\OrchestratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommunicationController extends Controller
{
    public function index(): View
    {
        $messages = AgentMessage::query()
            ->with(['project', 'task', 'senderAgent', 'senderUser', 'recipientAgent', 'recipientUser'])
            ->latest()
            ->limit(60)
            ->get();

        $agents = Agent::query()->orderBy('sort_order')->get();
        $projects = Project::query()->orderBy('name')->get();
        $activeMeeting = OfficeMeeting::query()->where('status', 'active')->latest('started_at')->first();
        $telegramLogs = TelegramMessage::query()->with('project')->latest()->limit(15)->get();

        return view('communication.index', compact('messages', 'agents', 'projects', 'activeMeeting', 'telegramLogs'));
    }

    public function store(Request $request, OrchestratorService $orchestrator): RedirectResponse
    {
        $data = $request->validate([
            'recipient_agent_id' => ['required', 'exists:agents,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'event_type' => ['required', 'in:directive,request_clarification,request_review,status_check'],
            'priority' => ['required', 'in:low,normal,high,critical'],
            'message' => ['required', 'string', 'min:3', 'max:3000'],
        ]);

        $recipient = Agent::query()->findOrFail($data['recipient_agent_id']);
        $project = ! empty($data['project_id']) ? Project::query()->find($data['project_id']) : null;

        $orchestrator->sendMessage(
            senderType: 'user',
            senderUser: $request->user(),
            senderAgent: null,
            recipientType: 'agent',
            recipientAgent: $recipient,
            eventType: $data['event_type'],
            payload: ['text' => trim($data['message'])],
            project: $project,
            priority: $data['priority'],
        );

        return back()->with('status', "Message dispatched to {$recipient->name}.");
    }

    public function retry(AgentMessage $message): RedirectResponse
    {
        if (! in_array($message->status, ['failed', 'dead_letter'], true)) {
            return back()->with('error', 'Only failed or dead-letter messages can be retried.');
        }

        $message->forceFill([
            'status' => 'dispatched',
            'error_message' => null,
        ])->save();

        return back()->with('status', "Message {$message->message_uuid} re-dispatched.");
    }

    public function startMeeting(Request $request, OfficeActivityService $activity): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'topic' => ['nullable', 'string', 'max:1000'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'participants' => ['required', 'array', 'min:1'],
            'participants.*' => ['string', 'exists:agents,slug'],
        ]);

        $project = ! empty($data['project_id']) ? Project::query()->find($data['project_id']) : null;
        $meeting = $activity->startMeeting($data['participants'], $data['title'], $data['topic'] ?? null, $project, $request->user());

        return back()->with('status', "Meeting '{$meeting->title}' started. ".count($meeting->participant_slugs).' agent(s) gathered at the Meeting Room table.');
    }

    public function endMeeting(Request $request, OfficeActivityService $activity): RedirectResponse
    {
        $ended = $activity->endMeeting(null, $request->user());

        return $ended
            ? back()->with('status', "Meeting '{$ended->title}' ended. Agents returned to their desks.")
            : back()->with('error', 'No active meeting found.');
    }
}
