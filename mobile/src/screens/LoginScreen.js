import { useState } from 'react';
import { KeyboardAvoidingView, Platform, StyleSheet, View } from 'react-native';
import { Button, HelperText, Text, TextInput, useTheme } from 'react-native-paper';
import { MaterialCommunityIcons } from '@expo/vector-icons';

export default function LoginScreen({ onLogin }) {
  const theme = useTheme();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [show, setShow] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [code, setCode] = useState('');
  const [needsCode, setNeedsCode] = useState(false);

  const submit = async () => {
    setError('');
    setBusy(true);
    try {
      await onLogin(email.trim(), password, code.trim());
    } catch (e) {
      if (e.twoFactor) setNeedsCode(true);
      setError(e.message);
      setBusy(false);
    }
  };

  return (
    <KeyboardAvoidingView style={[styles.root, { backgroundColor: theme.colors.background }]} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <View style={styles.box}>
        <View style={[styles.mark, { backgroundColor: '#16a34a' }]}>
          <MaterialCommunityIcons name="check-bold" size={34} color="#fff" />
        </View>
        <Text variant="headlineMedium" style={styles.title}>Ideia Desk</Text>
        <Text style={{ textAlign: 'center', color: theme.colors.onSurfaceVariant }}>Uma solução Ideia no Bolso</Text>
        <TextInput mode="outlined" label="E-mail" value={email} onChangeText={setEmail} autoCapitalize="none" autoCorrect={false}
          keyboardType="email-address" textContentType="username" autoComplete="email" />
        <TextInput mode="outlined" label="Senha" value={password} onChangeText={setPassword} secureTextEntry={!show}
          textContentType="password" autoComplete="current-password" onSubmitEditing={submit}
          right={<TextInput.Icon icon={show ? 'eye-off' : 'eye'} onPress={() => setShow(!show)} accessibilityLabel="Mostrar senha" />} />
        {needsCode && (
          <TextInput mode="outlined" label="Código de verificação" value={code} onChangeText={setCode} autoCapitalize="none"
            textContentType="oneTimeCode" autoComplete="one-time-code" onSubmitEditing={submit} autoFocus />
        )}
        {!!error && <HelperText type="error">{error}</HelperText>}
        <Button mode="contained" onPress={submit} loading={busy} disabled={busy || !email || !password} contentStyle={{ height: 48 }}>Entrar</Button>
      </View>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, justifyContent: 'center', padding: 24 },
  box: { width: '100%', maxWidth: 400, alignSelf: 'center', gap: 12 },
  mark: { width: 64, height: 64, borderRadius: 18, alignSelf: 'center', alignItems: 'center', justifyContent: 'center' },
  title: { textAlign: 'center', fontWeight: '800' },
});
