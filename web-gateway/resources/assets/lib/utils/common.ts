import { createTheme } from '@mui/material/styles';
import { zhTW } from '@mui/x-data-grid';
import { zhTW as coreZhTW } from '@mui/material/locale';

declare module '@mui/material/styles' {
    interface PaletteOptions {
        winner?: any;
        loser?: any;
        draw?: any;
    }
}
declare module '@mui/material/Chip' {
    interface ChipPropsColorOverrides {
        winner: true;
        loser: true;
        draw: true;
    }
}

const darkTheme = createTheme({
    palette: {
        mode: 'dark',
        primary: {
            50: "hsla(var(--ds-colour-b0))",
            100: "hsla(var(--ds-colour-b1))",
            200: "hsla(var(--ds-colour-b2))",
            300: "hsla(var(--ds-colour-b3))",
            400: "hsla(var(--ds-colour-b4))",
            500: "hsla(var(--ds-colour-b5))",
            600: "hsla(var(--ds-colour-b6))",
            700: "hsla(var(--ds-colour-b7))",
            800: "hsla(var(--ds-colour-b8))",
            900: "hsla(var(--ds-colour-b9))",
        },
        background: {
            default: "hsla(var(--ds-colour-b9))",
            paper: "hsla(var(--ds-colour-b9))",
        }
    },
    breakpoints: {
      values: {
        xs: 0,
        sm: 640,
        md: 768,
        lg: 1024,
        xl: 1280,
      },
    },
    components: {
        MuiIcon: {
          styleOverrides: {
            root: {
              // Match 24px = 3 * 2 + 1.125 * 16
              boxSizing: 'content-box',
              padding: 3,
              fontSize: '1.125rem',
            },
          },
        },
      },
},zhTW,coreZhTW);

const soaTheme = createTheme({
    palette: {
        mode: 'dark',
        primary: {
            main: '#474d70',
            contrastText: '#eaebef',
        },
        winner: {
            main: '#c9475e',
            contrastText: '#fae6eb',
        },
        loser: {
            main: '#77334a',
            contrastText: '#e6738d',
        },
        draw: {
            main: '#888a8f',
            contrastText: '#f5f7fd',
        }
    },
}, zhTW, coreZhTW);

const checkIsLogin = () => {
    try {
        return window.dsCore.currentUserOrFail.id > 0
    } catch (error) {
        return false
    }
}

const _configurations: { [key: string]: string } = {};
const initConfigurations = (a?: { [key: string]: string }) => {
    if (a) {
        Object.keys(a).forEach(key => _configurations[key] = a[key]);
    }
}

const getConfigurations = (k: string, d?: string) => {
    if (_configurations) {
        if (k in _configurations) {
            return _configurations[k];
        }
    };
    return d;
}

const ApplicationUtility = {
    'newBuff': function (d: number) {
        for (var f = '', g = 0; g < d; g++)
            f += String['fromCharCode'](((Math['floor']((1024 * Math['random']())) % 255) + 1));
        return f;
    },
}

function numberWithCommas(x: number) {
    return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

export { darkTheme, soaTheme, checkIsLogin, ApplicationUtility, numberWithCommas, initConfigurations, getConfigurations }
