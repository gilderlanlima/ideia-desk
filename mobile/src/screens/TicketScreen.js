import { useCallback, useRef, useState } from 'react';
import { KeyboardAvoidingView, Linking, Platform, ScrollView, StyleSheet, View } from 'react-native';
import { ActivityIndicator, Button, Card, Checkbox, HelperText, IconButton, List, Text, TextInput, useTheme } from 'react-native-paper';
import { useFocusEffect } from '@react-navigation/native';
import { useHeaderHeight } from '@react-navigation/elements';
import * as Clipboard from 'expo-clipboard';
import { api, formWithPhotos } from '../api';
import { useSession } from '../session';
import Photos from '../components/Photos';
import RemotePhotos from '../components/RemotePhotos';
import Select from '../components/Select';
import { Badges, column, when } from '../components/ui';

export default function TicketScreen({ route, navigation }) {
  const { id } = route.params;
  const theme = useTheme();
  const header = useHeaderHeight();
  const { me } = useSession();
  const [ticket, setTicket] = useState(null);
  const [error, setError] = useState('');
  const [body, setBody] = useState('');
  const [photos, setPhotos] = useState([]);
  const [internal, setInternal] = useState(false);
  const [busy, setBusy] = useState(false);
  const [attaching, setAttaching] = useState(false);
  const scroll = useRef(null);

  const load = useCallback(async () => {
    try {
      const data = await api(`tickets/${id}`);
      setTicket(data);
      navigation.setOptions({ title: data.number });
      setError('');
    } catch (e) {
      setError(e.message);
    }
  }, [id, navigation]);

  useFocusEffect(useCallback(() => {
    load();
    // As respostas chegam sozinhas enquanto o chamado esta aberto
    const timer = setInterval(load, 10000);
    return () => clearInterval(timer);
  }, [load]));

  const act = async (request) => {
    setBusy(true);
    setError('');
    try {
      await request();
      await load();
    } catch (e) {
      setError(e.message);
    }
    setBusy(false);
  };

  const send = () => act(async () => {
    const form = await formWithPhotos({ body: body.trim(), internal }, photos);
    await api(`tickets/${id}/comments`, { method: 'POST', body: form });
    setBody('');
    setPhotos([]);
    setInternal(false);
    setAttaching(false);
    setTimeout(() => scroll.current?.scrollToEnd({ animated: true }), 300);
  });

  const update = (changes) => act(() => api(`tickets/${id}`, {
    method: 'PATCH',
    body: { status: ticket.status.value, priority: ticket.priority.value, assignee_id: ticket.assignee_id, due_date: ticket.due_date, category_id: ticket.category_id, ...changes },
  }));

  if (!ticket) {
    return (
      <View style={[styles.center, { backgroundColor: theme.colors.background }]}>
        {error ? <Text>{error}</Text> : <ActivityIndicator />}
      </View>
    );
  }

  const muted = { color: theme.colors.onSurfaceVariant };

  return (
    <KeyboardAvoidingView style={{ flex: 1, backgroundColor: theme.colors.background }} behavior={Platform.OS === 'ios' ? 'padding' : 'height'} keyboardVerticalOffset={header}>
      <ScrollView ref={scroll} contentContainerStyle={[styles.content, column]} keyboardShouldPersistTaps="handled">
        <Text variant="titleLarge" style={{ fontWeight: '700' }}>{ticket.title}</Text>
        <Badges ticket={ticket} />
        <Card mode="outlined">
          <Card.Content style={{ gap: 4 }}>
            <Text style={muted}>Responsável: {ticket.assignee || 'ninguém ainda'}</Text>
            <Text style={muted}>Loja: {ticket.company}</Text>
            {!!ticket.category && <Text style={muted}>Categoria: {ticket.category}</Text>}
            {ticket.can.attend && ticket.sla === 'atrasado' && <Text style={{ color: theme.colors.error, fontWeight: '700' }}>Prazo vencido</Text>}
            {ticket.can.attend && ticket.sla === 'vencendo' && <Text style={{ fontWeight: '700' }}>Prazo vence em menos de 2 horas</Text>}
            {!!ticket.equipment && <Text style={muted}>Equipamento: {ticket.equipment}</Text>}
            {!!ticket.due_date && <Text style={muted}>Previsão: {ticket.due_date.split('-').reverse().join('/')}</Text>}
            <Text style={{ marginTop: 8 }}>{ticket.description}</Text>
            <RemotePhotos photos={ticket.photos} />
          </Card.Content>
        </Card>

        {ticket.can.confirm && (
          <Card mode="contained">
            <Card.Content style={{ gap: 8 }}>
              <Text>O suporte marcou como resolvido. Funcionou?</Text>
              <Button mode="contained" disabled={busy} onPress={() => act(() => api(`tickets/${id}/confirm`, { method: 'POST', body: { solved: true } }))}>Sim, concluir</Button>
              <Button mode="outlined" disabled={busy} onPress={() => act(() => api(`tickets/${id}/confirm`, { method: 'POST', body: { solved: false } }))}>Ainda não</Button>
            </Card.Content>
          </Card>
        )}

        {ticket.can.attend && (
          <Card mode="outlined">
            <List.Accordion title="Atendimento" left={(props) => <List.Icon {...props} icon="account-wrench" />}>
              <View style={{ padding: 12, gap: 8 }}>
                {ticket.assignee_id !== me.user.id && !ticket.status.finished && (
                  <Button mode="contained" icon="account-check" disabled={busy} onPress={() => act(() => api(`tickets/${id}/assume`, { method: 'POST' }))}>Assumir chamado</Button>
                )}
                <Select label="Categoria" value={ticket.category_id} options={[{ value: null, label: 'Sem categoria' }, ...(me.options.categories || [])]} onChange={(category_id) => update({ category_id })} />
                <Select label="Status" value={ticket.status.value} options={me.options.statuses} onChange={(status) => update({ status })} />
                <Select label="Prioridade" value={ticket.priority.value} options={me.options.priorities} onChange={(priority) => update({ priority })} />
                <Select label="Responsável" value={ticket.assignee_id} options={[{ value: null, label: 'Nenhum' }, ...ticket.attendants]} onChange={(assignee_id) => update({ assignee_id })} />
              </View>
            </List.Accordion>
          </Card>
        )}

        {ticket.machines.length > 0 && (
          <Card mode="outlined">
            <List.Accordion title="Acesso remoto da loja" left={(props) => <List.Icon {...props} icon="remote-desktop" />}>
              {ticket.machines.map((m) => [['AnyDesk', m.anydesk, 'anydesk:'], ['TeamViewer', m.teamviewer, 'https://start.teamviewer.com/']]
                .filter(([, code]) => code)
                .map(([tool, code, prefix]) => (
                  <List.Item key={`${m.id}${tool}`} title={code} description={`${m.name} · ${tool}${m.current ? ' · deste chamado' : ''}`}
                    onPress={() => Linking.openURL(prefix + code.replace(/ /g, '')).catch(() => setError(`Instale o ${tool} neste aparelho.`))}
                    right={() => <IconButton icon="content-copy" accessibilityLabel="Copiar código" onPress={() => Clipboard.setStringAsync(code.replace(/ /g, ''))} />} />
                )))}
            </List.Accordion>
          </Card>
        )}

        {/* Conversa como no WhatsApp */}
        {ticket.timeline.map((item) => (item.kind === 'event' ? (
          <Text key={item.key} variant="labelSmall" style={[styles.event, muted, { backgroundColor: theme.colors.surfaceVariant }]}>
            {item.author} {item.body} · {when(item.at)}
          </Text>
        ) : (
          <View key={item.key} style={[styles.bubble, item.sent ? styles.sent : styles.received,
            { backgroundColor: item.internal ? theme.colors.note : item.sent ? theme.colors.sent : theme.colors.surface, borderColor: theme.colors.outlineVariant }]}>
            {!item.mine && <Text variant="labelMedium" style={{ color: theme.colors.primary }}>{item.author}</Text>}
            {item.internal && <Text variant="labelSmall">🔒 Nota interna</Text>}
            {!!item.body && <Text>{item.body}</Text>}
            <RemotePhotos photos={item.photos} />
            <Text variant="labelSmall" style={[muted, { alignSelf: 'flex-end' }]}>{when(item.at)}</Text>
          </View>
        )))}

        {!!error && <HelperText type="error">{error}</HelperText>}

        {ticket.can.comment && (
          <View style={{ gap: 8, marginTop: 8 }}>
            {(attaching || photos.length > 0) && <Photos photos={photos} onChange={setPhotos} />}
            <View style={styles.composer}>
              <IconButton icon="camera" mode="contained-tonal" accessibilityLabel="Anexar foto" onPress={() => setAttaching(!attaching)} />
              <TextInput mode="outlined" placeholder="Mensagem" value={body} onChangeText={setBody} multiline style={{ flex: 1, maxHeight: 140 }} />
              <IconButton icon="send" mode="contained" accessibilityLabel="Enviar" disabled={busy || (!body.trim() && !photos.length)} onPress={send} />
            </View>
            {ticket.can.attend && (
              <Checkbox.Item label="Nota interna (a loja não vê)" status={internal ? 'checked' : 'unchecked'} onPress={() => setInternal(!internal)} />
            )}
          </View>
        )}
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 24 },
  content: { padding: 16, gap: 10, paddingBottom: 40 },
  event: { alignSelf: 'center', textAlign: 'center', borderRadius: 14, paddingHorizontal: 12, paddingVertical: 4, overflow: 'hidden' },
  bubble: { maxWidth: '84%', minWidth: 140, borderRadius: 16, borderWidth: 1, paddingHorizontal: 12, paddingVertical: 8, gap: 2 },
  sent: { alignSelf: 'flex-end', borderTopRightRadius: 4 },
  received: { alignSelf: 'flex-start', borderTopLeftRadius: 4 },
  composer: { flexDirection: 'row', alignItems: 'flex-end', gap: 4 },
});
