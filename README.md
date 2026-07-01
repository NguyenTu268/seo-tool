# SEO Article Rewriter Tool

This project is a lightweight SEO content tool that helps users rewrite articles with AI while generating keyword suggestions, SEO metadata, and an SEO checklist. It is designed for bloggers, content marketers, and website owners who want faster content optimization workflows.

## Live Demo

Try the live version here:
- https://primereviewnow.com/

## What this tool does

- Paste an existing article and rewrite it into SEO-friendly content
- Generate a focus keyword and secondary keywords
- Provide keyword reasoning and SEO recommendations
- Create SEO title, meta description, and URL slug suggestions
- Show a basic SEO checklist for the rewritten article
- Support rich text input with images for content reuse

## Tech Stack

- PHP for the backend API
- Vanilla JavaScript for the frontend experience
- HTML/CSS for the user interface
- OpenRouter API for AI-powered rewriting and keyword generation

## Project Structure

- index.php / index.html: main frontend entry point
- api/: PHP endpoints for rewriting and usage checks
- includes/: shared PHP logic for environment loading, API calls, and SEO analysis
- static/: frontend JavaScript and styles

## Local Development

1. Place the project in a PHP-enabled local server environment.
2. Make sure the environment variable OPENROUTER_API_KEY is set.
3. Open the app in your browser and start rewriting content.

## Deployment Notes

- GitHub Pages can host the frontend static files.
- The rewrite feature requires a working PHP backend with the OpenRouter API key configured.
- For full functionality, deploy the backend to a host such as Render, Railway, or another PHP-compatible platform.

## License

This project is for personal and educational use unless otherwise stated.
