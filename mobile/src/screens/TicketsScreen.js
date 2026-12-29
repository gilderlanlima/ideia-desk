import { useCallback, useState } from 'react';
import { FlatList, RefreshControl, ScrollView, StyleSheet, View } from 'react-native';
import { AnimatedFAB, Card, Chip, Searchbar, Text, useTheme } from 'react-native-paper';
import { useFocusEffect } from '@react-navigation/native';
import { api } from '../api';
import { useSession } from '../session';
import { Badges, column, Empty, when } from '../components/ui';

const VIEWS = [['abertos', 'Em aberto'], ['aguardando', 'Aguardando'], ['concluidos', 'Encerrados'], ['todos', 'Todos']];

export default function TicketsScreen({ navigation }) {
  const theme = useTheme();
  const { me } = useSession();
  const [view, setView] = useState('abertos');
  const [search, setSearch] = useState('');
  const [data, setData] = useState({ data: [], next_page: null, counts: null });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const canOpen = me.companies.some((c) => c.can_open);

  const load = useCallback(async (page = 1) => {
    setLoading(true);
    try {
      const result = await api(`tickets?view=${view}&page=${page}&q=${encodeURIComponent(search)}`);
      setData((old) => (page === 1 ? result : { ...result, data: [...old.data, ...result.data] }));
      setError('');
    } catch (e) {
      setError(e.message);
    }
    setLoading(false);
  }, [view, search]);

  useFocusEffect(useCallback(() => {
    const timer = setTimeout(() => load(1), search ? 400 : 0);
    // Atualiza sozinho enquanto a tela esta aberta
    const refresh = setInterval(() => load(1), 30000);
    return () => { clearTimeout(timer); clearInterval(refresh); };
  }, [load, search]));

  return (
    <View style={{ flex: 1, backgroundColor: theme.colors.background }}>
      <FlatList
        data={data.data}
        keyExtractor={(t) => String(t.id)}
        contentContainerStyle={[styles.list, column]}
        refreshControl={<RefreshControl refreshing={loading} onRefresh={() => load(1)} />}
        onEndReached={() => data.next_page && !loading && load(data.next_page)}
        ListHeaderComponent={
          <View style={{ gap: 10 }}>
            {data.counts && (
              <View style={styles.counts}>
                {[['Em aberto', data.counts.open], ['Urgentes', data.counts.urgent], ['Aguardando', data.counts.waiting]].map(([label, value]) => (
                  <Card key={label} style={{ flex: 1 }} mode="outlined">
                    <Card.Content style={{ paddingHorizontal: 12 }}>
                      <Text variant="headlineSmall" style={{ fontWeight: '800' }}>{value}</Text>
                      <Text variant="labelSmall" style={{ color: theme.colors.onSurfaceVariant }}>{label}</Text>
                    </Card.Content>
                  </Card>
                ))}
              </View>
            )}
            <Searchbar placeholder="Número ou assunto" value={search} onChangeText={setSearch} />
            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
              {VIEWS.map(([key, label]) => (
                <Chip key={key} selected={view === key} showSelectedCheck={false} mode={view === key ? 'flat' : 'outlined'} onPress={() => setView(key)}>{label}</Chip>
              ))}
            </ScrollView>
            {!!error && <Text style={{ color: theme.colors.danger }}>{error}</Text>}
          </View>
        }
        ListEmptyComponent={!loading && <Empty>Nenhum chamado aqui.</Empty>}
        renderItem={({ item }) => (
          <Card mode="outlined" onPress={() => navigation.navigate('Ticket', { id: item.id })}
            style={item.priority.urgent && !item.status.finished ? { borderLeftWidth: 4, borderLeftColor: theme.colors.danger } : null}>
            <Card.Content style={{ gap: 6 }}>
              <Text variant="titleMedium">{item.title}</Text>
              <Text variant="bodySmall" style={{ color: theme.colors.onSurfaceVariant }}>
                {item.number} · {item.company} · {when(item.created_at)}
              </Text>
              <Badges ticket={item} />
            </Card.Content>
          </Card>
        )}
      />
      {canOpen && <AnimatedFAB icon="plus" label="Novo chamado" extended style={styles.fab} onPress={() => navigation.navigate('NewTicket')} />}
    </View>
  );
}

const styles = StyleSheet.create({
  list: { padding: 16, gap: 10, paddingBottom: 96 },
  counts: { flexDirection: 'row', gap: 8 },
  fab: { position: 'absolute', right: 16, bottom: 16 },
});
