import { useCallback, useState } from 'react';
import { RefreshControl, ScrollView } from 'react-native';
import { Button, List, Text, useTheme } from 'react-native-paper';
import { useFocusEffect } from '@react-navigation/native';
import { api } from '../api';
import { column, when } from '../components/ui';

export default function NotificationsScreen({ navigation }) {
  const theme = useTheme();
  const [items, setItems] = useState([]);
  const [busy, setBusy] = useState(false);

  const load = useCallback(async () => {
    setBusy(true);
    await api('notifications').then((r) => setItems(r.data)).catch(() => {});
    setBusy(false);
  }, []);

  useFocusEffect(useCallback(() => { load(); }, [load]));

  const open = async (item) => {
    await api('notifications/read', { method: 'POST', body: { ticket_id: item.ticket_id } }).catch(() => {});
    navigation.navigate('Ticket', { id: item.ticket_id });
  };

  return (
    <ScrollView style={{ backgroundColor: theme.colors.background }} contentContainerStyle={[column, { paddingVertical: 8 }]}
      refreshControl={<RefreshControl refreshing={busy} onRefresh={load} />}>
      {items.some((i) => !i.read) && (
        <Button onPress={() => api('notifications/read', { method: 'POST' }).then(load).catch(() => {})}>Marcar tudo como lido</Button>
      )}
      {items.map((item) => (
        <List.Item key={item.id} onPress={() => open(item)} title={`${item.number} · ${item.title}`} titleStyle={{ fontWeight: item.read ? '400' : '700' }}
          description={`${item.message}\n${when(item.at)}`} descriptionNumberOfLines={3}
          left={(props) => <List.Icon {...props} icon={item.read ? 'bell-outline' : 'bell-ring'} />} />
      ))}
      {!busy && items.length === 0 && <Text style={{ textAlign: 'center', padding: 24, color: theme.colors.onSurfaceVariant }}>Nenhum aviso por aqui.</Text>}
    </ScrollView>
  );
}
