export default {
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
    ],
    theme: {
        extend: {
            colors: {
                teal: {
                    900: '#0C546C',
                    600: '#2B8AA9',
                    400: '#4EA5C1',
                },
                sky: {
                    100: '#CCE4FC',
                },
                orange: {
                    400: '#FF963B',
                    500: '#F77F05',
                    600: '#F05D0C',
                },
                amber: {
                    300: '#FFC571',
                },
                cream: '#FFFBF1',
                'white-ish': '#FBFDFF',
                brown: {
                    700: '#78430D',
                    900: '#4E2A05',
                },
            },
            fontFamily: {
                sans: ['Montserrat', 'sans-serif'],
            },
        },
    },
    plugins: [],
}