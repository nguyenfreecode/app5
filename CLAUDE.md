
# APP5 ERP PROJECT

## 1. Technology Stack
- Backend: PHP 8.5
- Framework: Phalcon 5.24
- Database: MariaDB 10.11
- Database name: app5
- Frontend: AdminLTE 4
- Development environment: Windows + XAMPP
- Project path: D:\work\web\devPhalcon5\app5
- Application URL: https://dev.local:1443/app5

## 2. Architecture
- Build a modular monolith ERP.
- One database for the entire ERP.
- Use table prefixes to separate business domains.
- System modules are shared across business modules.
- Business modules must follow the existing architecture.
- Avoid unnecessary dependencies and complexity.

## 3. Organization Structure
Company
  -> Branch
      -> Department
          -> Group

Business data must respect the organization scope.
System configuration and shared data follow their defined scope.

## 4. Database Rules
- Follow the project's database naming convention.
- Name new tables `<module>_<entity>`, with `_` between the module code and the entity: `sys_org_nodes`, not `sys_orgnodes`; `com010_items`, not `com010items`. Use plural snake_case for the entity.
- Existing tables without that `_` (e.g. `com001notifications`) keep their names; do not rename them unless asked.
- Use foreign keys where appropriate.
- Use indexes appropriately.
- Use soft delete by default.
- Support data restoration where applicable.
- Use transactions for multi-step business operations.
- Do not modify existing schema without approval.

## 5. Development Rules
- Inspect existing code before implementation.
- Reuse existing patterns and components.
- Keep changes small and focused.
- Do not rewrite unrelated files.
- Do not redesign UI unless requested.
- Follow existing RBAC and validation mechanisms.
- Avoid unnecessary packages and dependencies.

## 6. Working Rules
- Explain the actual problem before fixing it.
- For complex tasks, create a plan first.
- Do not edit files before approval when asked to analyze.
- Do not modify unrelated modules.
- Do not delete existing data.
- Never execute destructive database commands without approval.
- Never expose passwords, API keys or secrets.

## 7. Testing Rules
- Run PHP syntax checks after PHP changes.
- Run relevant tests when available.
- Check database changes.
- Report all modified files.
- Report tests that passed and failed.
- Never claim a test passed if it was not executed.

## 8. Response Format
- Explain briefly and clearly.
- List files changed.
- Explain important changes.
- Report test results.
- Identify remaining issues.
