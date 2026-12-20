# A-SDLC Governance & Native Subagent Registry

This workspace implements the 6-Layer Agentic SDLC architecture (Bhati, 2026).

## Active Subagents
1. **requirements-agent**: Elicits requirements and defines acceptance criteria.
2. **architect-agent**: Defines contracts, signatures, ADRs, and module boundaries.
3. **code-agent**: Scaffolds boilerplate and implements verified logic file-by-file.
4. **test-agent**: Generates and executes Pest/PHPUnit tests in the sandbox.

## L5 Governance Constraints
- Enforce strict WIP limit of maximum 2 active tickets.
- Human approval gates required before code changes or deployment.
- Enforce PHP >= 8.3.36 / 8.4.27 to mitigate CVE-2026-109618 and CVE-2026-109619.
