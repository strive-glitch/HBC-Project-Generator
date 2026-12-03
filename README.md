# HBC Project Generator

A beginner-friendly PHP web app for creating, editing, saving and printing six-stage Heritage-Based Curriculum project drafts.

## Requirements
- PHP 8.1 or newer
- A browser (Chrome works)
- PHP JSON support (normally enabled by default)

## Run locally in GitHub Codespaces
1. Create a new GitHub repository.
2. Add `index.php`, `style.css`, and `app.js` from this project.
3. Open the repository in a Codespace.
4. In the terminal, run:

   ```bash
   php -S 0.0.0.0:8000
   ```

5. Open the **Ports** tab, find port `8000`, and click the browser/open icon.
6. Create a project, edit the six stages and click **Save project**.

## Storage
Projects are saved in `data/projects.json`. The PHP app creates the `data` folder and JSON file automatically. Ensure the folder is writable on your hosting service.

## Important limitations
- This version creates a structured editable draft using built-in templates. It does **not** yet use a generative AI API.
- The print/export button opens the browser print dialog. Choose **Save as PDF**.
- The JSON file is suitable for a small prototype, not a public multi-user production service. For a deployed app with multiple students, use a database, authentication, access controls and backups.
- Do not put private API keys in browser JavaScript or commit them to GitHub.

## Suggested next upgrades
1. Add secure student accounts.
2. Replace JSON storage with MySQL.
3. Connect an AI provider from PHP using a server-side API key stored in environment variables.
4. Add project templates by subject and teacher review features.
