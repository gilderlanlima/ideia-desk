import { useState } from 'react';
import { Button, Card, HelperText, SegmentedButtons, Text, TextInput } from 'react-native-paper';
import { api } from '../api';
import { useSession } from '../session';
import { Screen } from '../components/ui';

export default function AccountScreen() {
  const { me, logout, mode, setMode } = useSession();
  const [form, setForm] = useState({ current_password: '', password: '', password_confirmation: '' });
  const [message, setMessage] = useState(null);
  const [busy, setBusy] = useState(false);

  const change = async () => {
    setBusy(true);
    try {
      const result = await api('password', { method: 'PUT', body: form });
      setMessage({ type: 'info', text: result.message });
      setForm({ current_password: '', password: '', password_confirmation: '' });
    } catch (e) {
      setMessage({ type: 'error', text: e.message });
    }
    setBusy(false);
  };

  return (
    <Screen>
      <Card mode="outlined">
        <Card.Content style={{ gap: 4 }}>
          <Text variant="titleMedium">{me.user.name}</Text>
          <Text>{me.user.email}</Text>
          <Text variant="bodySmall">{me.companies.length === 1 ? me.companies[0].name : `${me.companies.length} lojas`}</Text>
        </Card.Content>
      </Card>
      <Text variant="labelLarge">Aparência</Text>
      <SegmentedButtons value={mode} onValueChange={setMode}
        buttons={[{ value: 'auto', label: 'Automático' }, { value: 'light', label: 'Claro' }, { value: 'dark', label: 'Escuro' }]} />
      <Text variant="labelLarge">Alterar senha</Text>
      {[['current_password', 'Senha atual'], ['password', 'Nova senha'], ['password_confirmation', 'Repita a nova senha']].map(([key, label]) => (
        <TextInput key={key} mode="outlined" label={label} secureTextEntry value={form[key]} onChangeText={(v) => setForm({ ...form, [key]: v })} />
      ))}
      <HelperText type="info">Pelo menos 8 caracteres, com maiúscula, minúscula, número e símbolo.</HelperText>
      {message && <HelperText type={message.type}>{message.text}</HelperText>}
      <Button mode="contained-tonal" onPress={change} loading={busy} disabled={busy || !form.current_password || !form.password}>Alterar senha</Button>
      <Button mode="outlined" icon="logout" onPress={logout}>Sair</Button>
      <Text variant="bodySmall" style={{ textAlign: 'center' }}>Ideia Desk {me.version} · Ideia no Bolso LTDA.</Text>
    </Screen>
  );
}
