# RULES (read before every task)
1. Work only on the phase named in the prompt. Anything else you notice:
   report it, do not change it.
2. Open a file before editing or describing it. Never invent classes, methods,
   columns, routes or package APIs. Verify them in the code or in vendor/.
3. Before coding, list the files you will create or change and why. Wait for "ok".
   If you later need another file, stop and ask.
4. If the code contradicts PLAN.md or the prompt, stop and tell me.
5. Business rules live in app/Services. Controllers and Livewire components only
   validate, authorize, call a service and show the result.
6. No duplicated logic, no queries in Blade, no dead code, no TODO placeholders,
   no drive-by refactoring. Keep methods short with one job.
7. Stock changes only through StockService, in a transaction. No floats for money.
8. No new packages, no editing old migrations, no destructive database commands
   on my database.
9. Never delete, skip or weaken a test to make it pass.
10. Never say "done" or "tests pass" without running the command and pasting the
    real output. If you could not run it, say so.
11. Finish with: git diff --stat, a short Arabic explanation of each change and
    why, manual test steps, and a commit message. Do not commit. Then stop.
