import { useCallback, useState } from 'react';
import { FlatList, Linking, RefreshControl, View } from 'react-native';
import { AnimatedFAB, Button, Card, Chip, Searchbar, Text, useTheme } from 'react-native-paper';
import { useFocusEffect } from '@react-navigation/native';
import * as Clipboard from 'expo-clipboard';
import { api } from '../api';
import { useSession } from '../session';
import { column, Empty } from '../components/ui';

export default function EquipmentScreen({ navigation }) {
  const theme = useTheme();
  const { me } = useSession();
  const [items, setItems] = useState([]);
  const [search, setSearch] = useState('');
  const [loading, setLoading] = useState(true);
  const canCreate = me.companies.some((c) => c.can_manage_equipment);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      setItems((await api(`equipment?q=${encodeURIComponent(search)}`)).data);
    } catch {
      setItems([]);
    }
    setLoading(false);
  }, [search]);

  useFocusEffect(useCallback(() => {
    const timer = setTimeout(load, search ? 400 : 0);
    return () => clearTimeout(timer);
  }, [load, search]));

  const connect = (tool, code) => Linking.openURL((tool === 'AnyDesk' ? 'anydesk:' : 'https://start.teamviewer.com/') + code.replace(/ /g, '')).catch(() => {});

  return (
    <View style={{ flex: 1, backgroundColor: theme.colors.background }}>
      <FlatList
        data={items}
        keyExtractor={(e) => String(e.id)}
        contentContainerStyle={[{ padding: 16, gap: 10, paddingBottom: 96 }, column]}
        refreshControl={<RefreshControl refreshing={loading} onRefresh={load} />}
        ListHeaderComponent={<Searchbar placeholder="Nome, setor ou série" value={search} onChangeText={setSearch} />}
        ListEmptyComponent={!loading && <Empty>Nenhum equipamento cadastrado.</Empty>}
        renderItem={({ item }) => (
          <Card mode="outlined" onPress={item.can_edit ? () => navigation.navigate('EquipmentForm', { item }) : undefined}>
            <Card.Content style={{ gap: 6 }}>
              <Text variant="titleMedium">{item.name}</Text>
              <Text variant="bodySmall" style={{ color: theme.colors.onSurfaceVariant }}>
                {[item.type_label, item.company, item.sector, item.user_name].filter(Boolean).join(' · ')}
              </Text>
              {[['AnyDesk', item.anydesk], ['TeamViewer', item.teamviewer]].filter(([, code]) => code).map(([tool, code]) => (
                <View key={tool} style={{ flexDirection: 'row', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
                  <Chip icon="remote-desktop" onPress={() => connect(tool, code)}>{tool} {code}</Chip>
                  <Button compact icon="content-copy" onPress={() => Clipboard.setStringAsync(code.replace(/ /g, ''))}>Copiar</Button>
                </View>
              ))}
            </Card.Content>
          </Card>
        )}
      />
      {canCreate && <AnimatedFAB icon="plus" label="Equipamento" extended style={{ position: 'absolute', right: 16, bottom: 16 }} onPress={() => navigation.navigate('EquipmentForm', {})} />}
    </View>
  );
}
