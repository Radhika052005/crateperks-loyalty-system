# GitHub Submission & Commit Guide

Assignment 2 requires **regular, meaningful commits** showing how the project evolved. A single commit containing the entire finished application will lose marks.

## Recommended Workflow

1. Initialize a new local Git repository (or clone your empty public GitHub repository):
   ```bash
   git init
   git branch -M main
   ```
2. Verify `.env` is ignored (`git status` should never list `.env` or real database dumps).
3. Stage and commit logically as you review and test each stage:
   - `chore: initialize project structure, env template, and database schema`
   - `feat: implement authentication, CSRF protection, and CratePerks layout`
   - `feat: build customer dashboard, box code claiming, and reward redemption`
   - `feat: build factory admin console for products, codes, rewards, and customers`
   - `style: apply CratePerks emerald and amber responsive theme`
   - `test: add automated CLI unit tests and manual test plan`
   - `docs: complete README, assumptions, architecture diagrams, and AI log`
4. Push to a **public** GitHub repository and verify in an incognito/private browser window that the repository is accessible without login.

## Rules
- Never commit `.env`, passwords, API keys, or real customer records.
- Do not fabricate backdated historical commits.
