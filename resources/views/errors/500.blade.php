{{--
    Standalone on purpose: a 500 error can come from the database, the session or the assets themselves,
    so this page uses no layout, no Blade component, no @vite, no session and no auth. It must never fail in turn.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Something went wrong - SoloInvoice</title>
    <style>
        :root {
            color-scheme: light dark;
            --background: oklch(1 0 0);
            --foreground: oklch(0.21 0.02 165);
            --primary: oklch(0.5 0.12 165);
            --primary-foreground: oklch(1 0 0);
            --primary-soft: oklch(0.97 0.025 165);
            --muted-foreground: oklch(0.48 0.02 165);
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --background: oklch(0.18 0.015 165);
                --foreground: oklch(0.96 0.01 165);
                --primary: oklch(0.72 0.14 165);
                --primary-foreground: oklch(0.18 0.03 165);
                --primary-soft: oklch(0.25 0.04 165);
                --muted-foreground: oklch(0.74 0.03 165);
            }
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2rem;
            padding: 4rem 1.5rem;
            background: var(--background);
            color: var(--foreground);
            font-family: ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol', 'Noto Color Emoji';
            line-height: 1.5;
            text-align: center;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: -0.025em;
            color: var(--foreground);
            text-decoration: none;
        }

        .brand svg {
            width: 1.75em;
            height: 1.75em;
            flex-shrink: 0;
        }

        .brand-name span {
            color: var(--primary);
        }

        main {
            display: flex;
            max-width: 32rem;
            flex-direction: column;
            align-items: center;
            gap: 1.25rem;
            animation: enter 400ms ease-out both;
        }

        .icon {
            display: flex;
            width: 4rem;
            height: 4rem;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            background: var(--primary-soft);
            color: var(--primary);
            box-shadow: 0 0 0 1px color-mix(in srgb, var(--primary) 20%, transparent);
        }

        .icon svg {
            width: 2rem;
            height: 2rem;
        }

        .code {
            margin: 0;
            font-size: 0.875rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            color: var(--muted-foreground);
        }

        h1 {
            margin: 0;
            font-size: 1.875rem;
            font-weight: 700;
            letter-spacing: -0.025em;
            text-wrap: balance;
        }

        .description {
            margin: 0;
            font-size: 1.125rem;
            line-height: 1.625;
            color: var(--muted-foreground);
        }

        .button {
            display: inline-flex;
            min-height: 2.75rem;
            align-items: center;
            justify-content: center;
            margin-top: 0.5rem;
            padding: 0.625rem 1.25rem;
            border: 1px solid var(--primary);
            border-radius: 0.75rem;
            background: var(--primary);
            color: var(--primary-foreground);
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.25;
            text-decoration: none;
            transition: background-color 150ms ease, border-color 150ms ease;
        }

        .button:hover {
            background: color-mix(in srgb, black 12%, var(--primary));
            border-color: color-mix(in srgb, black 12%, var(--primary));
        }

        .button:focus-visible {
            outline: 2px solid var(--primary);
            outline-offset: 2px;
        }

        @keyframes enter {
            from {
                opacity: 0;
                transform: translateY(1rem);
            }
        }

        @media (min-width: 640px) {
            h1 {
                font-size: 2.25rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            main {
                animation: none;
            }

            .button {
                transition: none;
            }
        }
    </style>
</head>
<body>
    <a href="/" class="brand" aria-label="SoloInvoice">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" aria-hidden="true">
            <rect width="48" height="48" rx="11" fill="var(--primary)"/>
            <path d="M14 9h14l8 8v22a2 2 0 0 1-2 2H14a2 2 0 0 1-2-2V11a2 2 0 0 1 2-2Z" fill="#fff"/>
            <path d="M28 9v6a2 2 0 0 0 2 2h6" fill="var(--primary-soft)"/>
            <path d="m17.5 29.5 4.5 4.5 8.5-9.5" fill="none" stroke="var(--primary)" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span class="brand-name">Solo<span>Invoice</span></span>
    </a>

    <main data-test="error-page">
        <span class="icon">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
            </svg>
        </span>

        <p class="code" data-test="error-code">500</p>

        <h1 data-test="error-title">Something went wrong</h1>

        <p class="description">The problem is on our side, not yours. Please try again in a few minutes.</p>

        <a href="/" class="button" data-test="error-button">Back to home</a>
    </main>
</body>
</html>
