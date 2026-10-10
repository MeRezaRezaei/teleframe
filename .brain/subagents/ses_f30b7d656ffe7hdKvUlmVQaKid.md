# Subagent report `ses_f30b7d656ffe7hdKvUlmVQaKid`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f30ba0e40ffeLcEAAFnwRLZJzw`
- title: Leaf: verify agent-orchestration (@general subagent)
- started: 2026-09-23T17:20:08Z
- messages: 4
- tokens in/out/reasoning: 3776/736/0

---

VERIFY(agent-orchestration):
```
INSTALLED=present
REPO=present
BYTE-IDENTICAL=yes
name: agent-orchestration
description: Agent orchestration patterns for agentic loops, multi-agent coordination, alternative frameworks, and multi-scenario workflows. Use when building autonomous agent loops, coordinating multiple agents, evaluating CrewAI/AutoGen/Swarm, or orchestrating complex multi-step scenarios.
215 /home/me/.agents/skills/agent-orchestration/SKILL.md
```
NAME=agent-orchestration
DESC=Agent orchestration patterns for agentic loops, multi-agent coordination, alternative frameworks, and multi-scenario workflows
ROLE-ALIGN=aligned
EVIDENCE=cmp byte-identical yes; SKILL.md:79 covers supervisor fan-out/fan-in, confidence/LLM-arbitration conflict resolution, and result synthesis; timeouts present as scenario time budgets (30/90/300s).
