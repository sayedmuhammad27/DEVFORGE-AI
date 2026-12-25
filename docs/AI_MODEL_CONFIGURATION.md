# AI Model Configuration (Local Ollama Squad)

DEVFORGE AI defaults to **local Ollama** (`http://127.0.0.1:11434/v1`, stored at `D:\Ollama\models`, zero API key required) sized for **4 GB VRAM / 16 GB RAM** laptops:

- **DeepSeek R1 1.5B (`deepseek-r1:1.5b`, fallback `hermes3:3b`):** CEO, System Architect, Security Engineer, Code Reviewer.
- **Hermes 3 3B (`hermes3:3b`, fallback `deepseek-r1:1.5b`):** Project Manager, Business Analyst, UI/UX Designer, QA Engineer, DevOps Engineer.
- **Qwen 2.5 Coder 3B (`qwen2.5-coder:3b`, fallback `deepseek-r1:1.5b`):** Frontend Developer, Backend Developer, Database Engineer.

Larger optional Ollama tags (`deepseek-r1:8b`, `hermes3:8b`, `deepseek-coder-v2:latest`), OpenRouter (`:free`), and Google Gemini (Interactions API `v1beta/interactions`) remain registered as optional backups. OpenAI GPT and Anthropic Claude cloud APIs are pre-registered as disabled until API keys are added.

## Local Setup

```powershell
D:\Ollama\ollama.exe pull deepseek-r1:1.5b
D:\Ollama\ollama.exe pull hermes3:3b
D:\Ollama\ollama.exe pull qwen2.5-coder:3b
```
