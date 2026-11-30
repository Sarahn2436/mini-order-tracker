<style>
        .support-widget {
            --support-navy: #17134f;
            position: fixed;
            z-index: 50;
            right: 1.25rem;
            bottom: 1.25rem;
            font-family: Arial, sans-serif;
        }

        .support-toggle {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            margin-left: auto;
            padding: 0.8rem 1rem;
            border: 0;
            border-radius: 999px;
            background: var(--support-navy);
            color: #fff;
            font: inherit;
            font-weight: 700;
            box-shadow: 0 5px 18px rgb(15 23 42 / 25%);
            cursor: pointer;
        }

        .support-toggle:hover {
            background: #282273;
        }

        .support-panel {
            display: flex;
            flex-direction: column;
            width: min(23rem, calc(100vw - 2rem));
            height: min(31rem, calc(100dvh - 6rem));
            margin-bottom: 0.75rem;
            overflow: hidden;
            border: 1px solid #d1d5db;
            border-radius: 0.875rem;
            background: #fff;
            box-shadow: 0 12px 35px rgb(15 23 42 / 24%);
        }

        .support-panel[hidden] {
            display: none;
        }

        .support-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.9rem 1rem;
            background: var(--support-navy);
            color: #fff;
        }

        .support-panel-header h2 {
            margin: 0;
            font-size: 1rem;
        }

        .support-close {
            border: 0;
            background: transparent;
            color: #fff;
            font-size: 1.4rem;
            cursor: pointer;
        }

        .support-messages {
            display: flex;
            flex: 1;
            flex-direction: column;
            gap: 0.65rem;
            padding: 1rem;
            overflow-y: auto;
            background: #f8fafc;
        }

        .support-message {
            max-width: 86%;
            padding: 0.65rem 0.75rem;
            border-radius: 0.75rem;
            background: #e5e7eb;
            color: #111827;
            overflow-wrap: anywhere;
        }

        .support-message--customer {
            align-self: flex-end;
            background: #e0e7ff;
        }

        .support-message--admin {
            align-self: flex-start;
            background: #e5e7eb;
        }

        .support-message p {
            margin: 0.2rem 0;
            white-space: pre-wrap;
        }

        .support-message small {
            color: #4b5563;
            font-size: 0.7rem;
        }

        .support-compose {
            display: flex;
            align-items: flex-end;
            gap: 0.5rem;
            padding: 0.75rem;
            border-top: 1px solid #e5e7eb;
        }

        .support-compose textarea {
            flex: 1;
            min-width: 0;
            min-height: 2.6rem;
            max-height: 6rem;
            resize: vertical;
            padding: 0.6rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            font: inherit;
        }

        .support-compose button {
            padding: 0.65rem 0.8rem;
            border: 0;
            border-radius: 0.5rem;
            background: var(--support-navy);
            color: #fff;
            font: inherit;
            cursor: pointer;
        }

        .support-compose button:disabled {
            opacity: 0.55;
            cursor: wait;
        }

        .support-status {
            min-height: 1rem;
            margin: 0;
            padding: 0 0.75rem 0.5rem;
            color: #b91c1c;
            font-size: 0.8rem;
        }

        @media (max-width: 480px) {
            .support-widget {
                right: 0.75rem;
                bottom: 0.75rem;
            }
        }
    </style>