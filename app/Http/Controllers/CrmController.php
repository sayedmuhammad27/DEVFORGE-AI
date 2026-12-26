<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\CrmConversation;
use App\Services\CrmService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CrmController extends Controller
{
    public function index(Request $request, CrmService $crmService): View
    {
        $conversations = CrmConversation::query()
            ->with(['project', 'user'])
            ->withCount('messages')
            ->latest('last_message_at')
            ->latest('id')
            ->get();

        $activeId = (int) $request->query('conversation', 0);
        $active = $activeId > 0
            ? $conversations->firstWhere('id', $activeId)
            : $conversations->first();

        if (! $active) {
            $active = $crmService->getOrCreateConversation(
                'web',
                'director-'.$request->user()->id,
                $request->user()->name,
                $request->user(),
                'id',
            );
            $conversations = collect([$active->load(['project', 'user'])->loadCount('messages')]);
        }

        $active->load(['messages', 'project']);
        $crmAgent = Agent::query()->where('slug', 'customer-relations-manager')->with(['modelConfig.provider', 'permissions.tool'])->first();

        return view('crm.index', compact('conversations', 'active', 'crmAgent'));
    }

    public function send(Request $request, CrmConversation $conversation, CrmService $crmService): RedirectResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:3000'],
        ]);

        $lang = preg_match('/\b(hello|hi|please|want|need|build|project|status|how|what|thanks)\b/i', $data['message']) && ! preg_match('/\b(saya|aku|kamu|mau|buat|bikin|proyek|tolong|halo|hai|gimana|bagaimana)\b/i', $data['message'])
            ? 'en'
            : 'id';

        $res = $crmService->handleCustomerMessage(
            $conversation->channel,
            $conversation->external_chat_id,
            $data['message'],
            $conversation->customer_name ?: $request->user()->name,
            $request->user(),
            $lang,
        );

        return redirect()->route('crm.index', ['conversation' => $res['conversation']->id])
            ->with($res['ok'] ? 'status' : 'error', $res['ok'] ? 'CRM replied.' : 'CRM hit an error (message saved).');
    }

    public function submitBrief(Request $request, CrmConversation $conversation, CrmService $crmService): RedirectResponse
    {
        $res = $crmService->submitConversationBriefToCeo($conversation, $request->user(), $conversation->channel === 'telegram' ? $conversation->external_chat_id : null, $conversation->language ?: 'id');

        return redirect()->route('crm.index', ['conversation' => $conversation->id])
            ->with($res['ok'] ? 'status' : 'error', $res['message']);
    }

    public function newConversation(Request $request, CrmService $crmService): RedirectResponse
    {
        $conv = $crmService->startNewConversation(
            'web',
            'director-'.$request->user()->id,
            $request->user()->name,
            $request->user(),
            'id',
        );

        return redirect()->route('crm.index', ['conversation' => $conv->id])
            ->with('status', 'Started a fresh CRM conversation.');
    }
}
