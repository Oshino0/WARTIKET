export default {
  content: ['./resources/**/*.blade.php', './public/js/**/*.js', './app/**/*.php',
    './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php'],
  theme: {
      extend: {
        fontFamily: {
          sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
        },
        // Type scale 12/14/16/20/24/32/48/64; line-heights sit on the 4px grid
        fontSize: {
          xs: ['0.75rem', '1rem'], sm: ['0.875rem', '1.25rem'], base: ['1rem', '1.5rem'],
          lg: ['1.125rem', '1.5rem'], xl: ['1.25rem', '1.75rem'], '2xl': ['1.5rem', '2rem'],
          '3xl': ['1.875rem', '2.25rem'], '4xl': ['2.5rem', '3rem'], '5xl': ['3rem', '3.5rem'],
        },
        colors: {
          brand: {
            DEFAULT: '#6D28D9',
            accent: '#A78BFA',
            surface: '#F5F3FF',
            ink: '#1F2937',
            soft: '#EDE9FE',
          },
        },
        boxShadow: {
          card: '0 1px 2px rgba(109,40,217,0.04), 0 8px 24px rgba(109,40,217,0.06)',
          'card-hover': '0 4px 12px rgba(109,40,217,0.08), 0 16px 40px rgba(109,40,217,0.1)',
          soft: '0 2px 12px rgba(15,23,42,0.04)',
        },
      },
    },
};
