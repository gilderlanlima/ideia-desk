import { MD3DarkTheme, MD3LightTheme } from 'react-native-paper';

export const lightTheme = {
  ...MD3LightTheme,
  colors: {
    ...MD3LightTheme.colors,
    primary: '#15803d', onPrimary: '#ffffff', primaryContainer: '#dcfce7', onPrimaryContainer: '#14532d',
    secondaryContainer: '#dcfce7', onSecondaryContainer: '#14532d',
    background: '#f8fafc', surface: '#ffffff', surfaceVariant: '#f1f5f9', onSurface: '#1e293b', onSurfaceVariant: '#64748b',
    outline: '#cbd5e1', outlineVariant: '#e2e8f0',
    elevation: { ...MD3LightTheme.colors.elevation, level1: '#ffffff', level2: '#ffffff', level3: '#ffffff' },
    sent: '#d9fdd3', note: '#fff7db', danger: '#c62828',
  },
};

export const darkTheme = {
  ...MD3DarkTheme,
  colors: {
    ...MD3DarkTheme.colors,
    primary: '#4ade80', onPrimary: '#052e16', primaryContainer: '#14532d', onPrimaryContainer: '#dcfce7',
    secondaryContainer: '#14532d', onSecondaryContainer: '#dcfce7',
    background: '#0f1512', surface: '#161e1a', surfaceVariant: '#1f2a24', onSurface: '#e4ece7', onSurfaceVariant: '#98a89f',
    outline: '#3b4a42', outlineVariant: '#28342e',
    elevation: { ...MD3DarkTheme.colors.elevation, level1: '#161e1a', level2: '#1a241f', level3: '#1f2a24' },
    sent: '#14532d', note: '#35300f', danger: '#ff8a80',
  },
};
