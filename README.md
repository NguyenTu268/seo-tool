# SEO Tool

This project is a small PHP-based SEO article rewriter frontend with a backend API endpoint.

## Deployment options

### 1. GitHub Pages (frontend only)
GitHub Pages can host the static frontend files, but this project cannot run its PHP backend there.

Why:
- The app uses PHP files in the `api/` and `includes/` folders.
- GitHub Pages only serves static files such as HTML, CSS, and JavaScript.

### 2. Recommended setup
Use GitHub Pages for the frontend and deploy the PHP backend to a host that supports PHP, such as:
- Render
- Railway
- Fly.io
- InfinityFree
- Hostinger / cPanel / VPS

Then set:
- `APP_API_BASE_URL=https://your-backend-url`

### 3. GitHub repository
1. Create a new repository on GitHub.
2. Push the project:
   ```bash
   git init
   git add .
   git commit -m "Initial commit"
   git branch -M main
   git remote add origin https://github.com/your-username/your-repo.git
   git push -u origin main
   ```
3. Enable GitHub Pages in the repository settings.
4. Choose the `main` branch and the root folder.

### 4. Backend requirement
To make the rewrite feature work, the server must expose:
- `/api/rewrite.php`
- and the PHP runtime must have access to the `OPENROUTER_API_KEY` environment variable.

## Notes
- The frontend now uses relative paths so it can work better from a subpath.
- The app expects the backend URL to be configured via the `APP_API_BASE_URL` environment variable when hosted separately.
