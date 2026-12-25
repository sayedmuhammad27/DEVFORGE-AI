# Communication Protocol

All agent-to-agent and Human-Director-to-agent communications traverse `OrchestratorService::sendMessage()` and persist in `agent_messages`.

## Structured Envelope

| Field | Purpose |
|---|---|
| `message_uuid` | Unique UUID per dispatched message |
| `project_id`, `task_id` | Optional scoping to project and task |
| `sender_type`, `sender_agent_id` / `sender_user_id` | Strict separation of human and AI senders |
| `recipient_type`, `recipient_agent_id` / `recipient_user_id` | Target agent or Human Director |
| `event_type` | `project_intake`, `project_standby`, `directive`, `request_clarification`, `request_review`, `status_check`, etc. |
| `priority` | `low`, `normal`, `high`, `critical` |
| `payload` | JSON payload body |
| `correlation_id` | Links threaded multi-hop conversations |
| `hop_count` | Tracks consecutive hops to prevent infinite loops |
| `status` | `pending`, `dispatched`, `delivered`, `processed`, `failed`, `dead_letter` |

## Loop & Failure Protection

- `max_agent_hops` (default `8`, configurable in `/settings`) causes `sendMessage()` to throw a `RuntimeException` and escalate to the Human Director when exceeded.
- Failed messages increment `retry_count` up to `max_retries` (default `3`), after which they move to `dead_letter`. The Communication Center (`/communication`) lets the Human Director retry failed or dead-letter entries explicitly.
