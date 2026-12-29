import { useCallback, useEffect, useState } from 'react';
import { Platform, useColorScheme, View } from 'react-native';
import { ActivityIndicator, Button, PaperProvider, Text } from 'react-native-paper';
import { MaterialCommunityIcons } from '@expo/vector-icons';
import { DarkTheme, DefaultTheme, NavigationContainer } from '@react-navigation/native';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { StatusBar } from 'expo-status-bar';

import { api, onSessionExpired, setToken } from './src/api';
import { storage } from './src/storage';
import { Session, useSession } from './src/session';
import { darkTheme, lightTheme } from './src/theme';
import LoginScreen from './src/screens/LoginScreen';
import TicketsScreen from './src/screens/TicketsScreen';
import NewTicketScreen from './src/screens/NewTicketScreen';
import TicketScreen from './src/screens/TicketScreen';
import EquipmentScreen from './src/screens/EquipmentScreen';
import EquipmentFormScreen from './src/screens/EquipmentFormScreen';
import AccountScreen from './src/screens/AccountScreen';
import NotificationsScreen from './src/screens/NotificationsScreen';

const Stack = createNativeStackNavigator();
const Tabs = createBottomTabNavigator();
const icon = (name) => ({ color, size }) => <MaterialCommunityIcons name={name} color={color} size={size} />;

function Home() {
  const { me } = useSession();
  const [unread, setUnread] = useState(0);
  useEffect(() => {
    const check = () => api('notifications').then((r) => setUnread(r.unread)).catch(() => {});
    check();
    const timer = setInterval(check, 30000);
    return () => clearInterval(timer);
  }, []);
  return (
    <Tabs.Navigator screenOptions={{ headerTitleAlign: 'left' }}>
      <Tabs.Screen name="Chamados" component={TicketsScreen} options={{ tabBarIcon: icon('ticket-confirmation-outline') }} />
      {me.can_see_equipment && <Tabs.Screen name="Equipamentos" component={EquipmentScreen} options={{ tabBarIcon: icon('desktop-classic') }} />}
      <Tabs.Screen name="Avisos" component={NotificationsScreen} options={{ tabBarIcon: icon('bell-outline'), tabBarBadge: unread || undefined }} />
      <Tabs.Screen name="Conta" component={AccountScreen} options={{ tabBarIcon: icon('account-circle-outline') }} />
    </Tabs.Navigator>
  );
}

export default function App() {
  const system = useColorScheme();
  const [mode, setModeState] = useState('auto');
  const [me, setMe] = useState(null);
  const [state, setState] = useState('loading'); // loading | out | in | offline
  const dark = mode === 'auto' ? system === 'dark' : mode === 'dark';
  const theme = dark ? darkTheme : lightTheme;

  const forget = useCallback(async () => {
    setToken(null);
    await storage.remove('token');
    setMe(null);
    setState('out');
  }, []);

  const enter = useCallback(async () => {
    setState('loading');
    try {
      setMe(await api('me'));
      setState('in');
    } catch {
      setState((current) => (current === 'out' ? 'out' : 'offline'));
    }
  }, []);

  useEffect(() => {
    onSessionExpired(forget);
    (async () => {
      setModeState((await storage.get('mode')) || 'auto');
      const token = await storage.get('token');
      if (!token) return setState('out');
      setToken(token);
      return enter();
    })();
  }, [enter, forget]);

  const login = async (email, password, code) => {
    const { token } = await api('login', { method: 'POST', body: { email, password, code, device: `${Platform.OS} ${Platform.Version ?? ''}`.trim() } });
    setToken(token);
    await storage.set('token', token);
    await enter();
  };

  const logout = async () => {
    await api('logout', { method: 'POST' }).catch(() => {});
    await forget();
  };

  const setMode = (value) => {
    setModeState(value);
    storage.set('mode', value);
  };

  const base = dark ? DarkTheme : DefaultTheme;
  const navigationTheme = { ...base, colors: { ...base.colors, primary: theme.colors.primary, background: theme.colors.background, card: theme.colors.surface, text: theme.colors.onSurface, border: theme.colors.outlineVariant } };

  return (
    <SafeAreaProvider>
      <PaperProvider theme={theme}>
        <StatusBar style={dark ? 'light' : 'dark'} />
        {state === 'loading' && (
          <View style={{ flex: 1, justifyContent: 'center', backgroundColor: theme.colors.background }}><ActivityIndicator /></View>
        )}
        {state === 'offline' && (
          <View style={{ flex: 1, justifyContent: 'center', alignItems: 'center', gap: 12, padding: 24, backgroundColor: theme.colors.background }}>
            <Text>Sem conexão com o servidor.</Text>
            <Button mode="contained" onPress={enter}>Tentar de novo</Button>
            <Button onPress={forget}>Sair</Button>
          </View>
        )}
        {state === 'out' && <LoginScreen onLogin={login} />}
        {state === 'in' && me && (
          <Session.Provider value={{ me, logout, mode, setMode }}>
            <NavigationContainer theme={navigationTheme}>
              <Stack.Navigator>
                <Stack.Screen name="Home" component={Home} options={{ headerShown: false, title: 'Início' }} />
                <Stack.Screen name="NewTicket" component={NewTicketScreen} options={{ title: 'Novo chamado' }} />
                <Stack.Screen name="Ticket" component={TicketScreen} options={{ title: 'Chamado' }} />
                <Stack.Screen name="EquipmentForm" component={EquipmentFormScreen} options={{ title: 'Equipamento' }} />
              </Stack.Navigator>
            </NavigationContainer>
          </Session.Provider>
        )}
      </PaperProvider>
    </SafeAreaProvider>
  );
}
