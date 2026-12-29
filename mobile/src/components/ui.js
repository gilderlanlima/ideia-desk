import { ScrollView, StyleSheet, View } from 'react-native';
import { Chip, Text, useTheme } from 'react-native-paper';

// Em tablet o conteudo fica centralizado, sem esticar de ponta a ponta
export const column = { width: '100%', maxWidth: 720, alignSelf: 'center' };

export function Screen({ children, refreshControl, contentStyle }) {
  const theme = useTheme();
  return (
    <ScrollView
      style={{ backgroundColor: theme.colors.background }}
      contentContainerStyle={[styles.content, column, contentStyle]}
      refreshControl={refreshControl}
      keyboardShouldPersistTaps="handled"
      automaticallyAdjustKeyboardInsets
    >
      {children}
    </ScrollView>
  );
}

export function Badges({ ticket }) {
  const theme = useTheme();
  return (
    <View style={styles.badges}>
      {ticket.priority.urgent && (
        <Chip compact icon="alert" textStyle={{ color: theme.colors.danger }} style={{ backgroundColor: theme.colors.surfaceVariant }}>
          {ticket.priority.label}
        </Chip>
      )}
      <Chip compact>{ticket.status.label}</Chip>
    </View>
  );
}

export function Empty({ children }) {
  const theme = useTheme();
  return <Text style={[styles.empty, { color: theme.colors.onSurfaceVariant }]}>{children}</Text>;
}

export const when = (iso) => {
  const d = new Date(iso);
  const two = (n) => String(n).padStart(2, '0');
  return `${two(d.getDate())}/${two(d.getMonth() + 1)} ${two(d.getHours())}:${two(d.getMinutes())}`;
};

const styles = StyleSheet.create({
  content: { padding: 16, gap: 12, paddingBottom: 40 },
  badges: { flexDirection: 'row', flexWrap: 'wrap', gap: 6 },
  empty: { textAlign: 'center', paddingVertical: 32 },
});
