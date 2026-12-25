# DEVFORGE AI Project Overview

**Tagline:** Where Intelligent Agents Build Real Software.

DEVFORGE AI is an autonomous virtual software development company controlled by a single Human Director. It combines a Laravel 12 + Livewire + Tailwind CSS control plane, a Three.js isometric virtual office with 12 individual AI employee rooms and 9 shared facilities, and an approval-gated multi-agent workflow.

## Core Principles

- Laravel acts as the central control plane for identities, projects, tasks, approvals, model configurations, artifacts, and audit logs.
- AI execution relies on real configured provider adapters (`OpenAI`, `Anthropic`, `Google Gemini`, `Ollama`, or OpenAI-compatible endpoints) with no simulated outputs.
- UI UX Pro Max (`.agents/skills/ui-ux-pro-max`, v2.15.0) is installed and integrated as the mandatory design intelligence source for application interfaces.
- Every sensitive operation uses explicit Level 1 / Level 2 / Level 3 authorization checks enforced by `ApprovalEngine` and `DeploymentService`.
- Unresolved critical QA or security findings block release promotion.

## Current Implementation Status

Core platform (auth, first-run Human Director setup, RBAC, 30+ normalized tables), UI UX Pro Max integration, 3D isometric virtual office with 2D map fallback, Model Registry with encrypted write-only credentials, workspace isolation with path-traversal protection, message bus with hop-limit loop protection, 19 functional web modules, Docker Compose manifests, and automated PHPUnit tests are implemented. Live PostgreSQL, Redis, Docker sandbox containers, and cloud LLM calls require host service provisioning and API keys configured by the Human Director.
