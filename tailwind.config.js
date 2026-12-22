import defaultTheme from 'tailwindcss/defaultTheme';

/**
 * Olami design tokens.
 *
 * Contrast pairings (WCAG 2.1):
 *   aubergine on light 15.6 · aubergine on blush 11.4 · aubergine on saffron 8.3
 *   white on ember 5.9 · ember on light 5.5 · muted on light 6.2 · muted on blush 4.5
 *   muted-on-dark on aubergine 9.0
 *   ember on blush 4.0 -> large text only (24px+, or 19px+ bold)
 * Never use: ember on saffron, aubergine on ember, saffron on ember (all 2.9).
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/View/**/*.php',
    ],
    // Tones are applied from data (tone-{{ $tone }}), so list them explicitly.
    safelist: [
        { pattern: /^tone-(light|white|saffron|blush|aubergine|ember)$/ },
    ],
    theme: {
        extend: {
            colors: {
                aubergine: {
                    DEFAULT: '#2A1526',
                    soft: '#3D2238',
                },
                saffron: {
                    DEFAULT: '#F0A63A',
                    soft: '#F6C47A',
                },
                ember: {
                    DEFAULT: '#B5371F',
                    deep: '#962C18',
                },
                blush: {
                    DEFAULT: '#F3C9CF',
                    soft: '#F8DFE2',
                },
                light: '#FBF4F1',
                muted: {
                    DEFAULT: '#6B5563',
                    'on-dark': '#C9B8C3',
                },
                line: {
                    DEFAULT: 'rgb(42 21 38 / 0.14)',
                    'on-dark': 'rgb(251 244 241 / 0.18)',
                },
            },
            fontFamily: {
                display: ['"Young Serif"', 'Georgia', 'Cambria', 'serif'],
                sans: ['"Instrument Sans Variable"', '"Instrument Sans"', ...defaultTheme.fontFamily.sans],
            },
            fontSize: {
                // Fluid display sizes: phone -> desktop. display-xl is 44px at 360,
                // 46px at 390 and 130px at 1440: the most that lets "Extraordinary"
                // (about 7x the font size wide) fit a phone screen.
                'display-xl': ['clamp(2.75rem, 0.958rem + 7.96vw, 8.125rem)', { lineHeight: '0.94', letterSpacing: '-0.025em' }],
                'display-lg': ['clamp(2.375rem, 1.2rem + 4.6vw, 5.5rem)', { lineHeight: '0.98', letterSpacing: '-0.02em' }],
                'display-md': ['clamp(2rem, 1.3rem + 2.8vw, 4rem)', { lineHeight: '1.02', letterSpacing: '-0.015em' }],
                'display-sm': ['clamp(1.5rem, 1.2rem + 1.2vw, 2.25rem)', { lineHeight: '1.1', letterSpacing: '-0.01em' }],
                lead: ['clamp(1.125rem, 1rem + 0.45vw, 1.375rem)', { lineHeight: '1.55' }],
                eyebrow: ['0.8125rem', { lineHeight: '1.2', letterSpacing: '0.14em' }],
            },
            spacing: {
                section: 'clamp(4.5rem, 3rem + 6vw, 9rem)',
                gutter: 'clamp(1.25rem, 0.8rem + 2vw, 3rem)',
                tap: '2.75rem', // 44px minimum touch target
            },
            maxWidth: {
                page: '90rem',
                content: '75rem',
                prose: '38rem',
            },
            borderRadius: {
                arch: '999px 999px 0 0',
                'arch-sm': '12rem 12rem 0 0',
            },
            transitionTimingFunction: {
                soft: 'cubic-bezier(0.2, 0.7, 0.2, 1)',
            },
            transitionDuration: {
                250: '250ms',
                400: '400ms',
            },
            keyframes: {
                marquee: {
                    from: { transform: 'translate3d(0, 0, 0)' },
                    to: { transform: 'translate3d(-50%, 0, 0)' },
                },
                'rise-in': {
                    from: { opacity: '0', transform: 'translate3d(0, 8px, 0)' },
                    to: { opacity: '1', transform: 'translate3d(0, 0, 0)' },
                },
            },
            animation: {
                marquee: 'marquee var(--marquee-duration, 60s) linear infinite',
                'rise-in': 'rise-in 400ms cubic-bezier(0.2, 0.7, 0.2, 1) both',
            },
        },
    },
    plugins: [],
};
