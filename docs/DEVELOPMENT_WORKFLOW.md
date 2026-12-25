# Development Workflow (13 Phases)

1. **Project Intake:** Human Director submits brief in `/projects`. `OrchestratorService` creates environments, brief memory, intake message, CEO task, and workspace.
2. **Project Planning:** PM Agent generates the sequenced 10-stage department task plan with blocking dependencies.
3. **Requirements:** Business Analyst produces BRD, SRS, user stories, and acceptance criteria.
4. **System Architecture:** System Architect produces system architecture, ERD draft, API specs, and ADRs.
5. **UI/UX Design:** UI/UX Designer runs UI UX Pro Max (`MASTER.md` + `pages/*.md`).
6. **Development:** Database Engineer, Backend Developer, and Frontend Developer collaborate on isolated task branches (`agent/<slug>/<task-code>`).
7. **Integration:** Integrate approved branches and shared contracts.
8. **Quality Assurance:** QA Engineer logs automated test results in `/testing`; failures automatically generate bug tasks.
9. **Security Review:** Security Engineer records scans in `/security`; critical findings set project status to `blocked`.
10. **Code Review:** Code Reviewer verifies standards and architecture compliance before protected branch merge (Level 2 approval).
11. **Staging:** DevOps prepares staging and requests Level 2 approval.
12. **Production:** Human Director explicitly approves Level 3 production deployment in `/approvals`; `DeploymentService` blocks release if critical findings remain or approval is absent/expired.
13. **Delivery:** Package source code, install guides, test/security reports, and executive summary.
