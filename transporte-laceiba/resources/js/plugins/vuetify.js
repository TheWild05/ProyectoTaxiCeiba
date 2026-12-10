import 'vuetify/styles';
import '../../css/tema.css';

import { createVuetify } from 'vuetify';
import * as components from 'vuetify/components';
import * as directives from 'vuetify/directives';

export default createVuetify({
    components,
    directives,

    theme: {
        defaultTheme: 'claro',

        themes: {
            claro: {
                dark: false,
                colors: {
                    background: '#FFFFFF',
                    surface: '#FFFFFF',
                    'surface-light': '#F5F5F5',
                    primary: '#00FF7F',
                    'on-primary': '#0B2A1A',
                    secondary: '#EF6C00',
                    'on-secondary': '#FFFFFF',
                    error: '#C62828',
                    'on-error': '#FFFFFF',
                    warning: '#EF6C00',
                    'on-warning': '#FFFFFF',
                    success: '#00A854',
                    info: '#1565C0',
                    // Verde oscuro de la barra superior y de los textos verdes sobre blanco
                    oscuro: '#0B3D20',
                    'on-oscuro': '#FFFFFF',
                },
            },
        },
    },

    // Valores por defecto para que todas las pantallas se vean iguales
    defaults: {
        VAppBar: {
            color: 'oscuro',
            flat: true,
        },
        VBtn: {
            variant: 'flat',
        },
        VTextField: {
            variant: 'outlined',
            color: 'oscuro',
        },
        VTextarea: {
            variant: 'outlined',
            color: 'oscuro',
        },
        VSelect: {
            variant: 'outlined',
            color: 'oscuro',
        },
        // Sin iconos porque el proyecto no tiene instalada la fuente de iconos
        VFileInput: {
            variant: 'outlined',
            color: 'oscuro',
            prependIcon: '',
            clearable: false,
        },
    },
});
