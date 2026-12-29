// Fotos do chamado exigem o token: nunca ficam em endereco publico
import { useEffect, useState } from 'react';
import { Image, Modal, Platform, Pressable, StyleSheet, View } from 'react-native';
import { authHeader, BASE } from '../api';

function Photo({ path, style, resizeMode }) {
  const [uri, setUri] = useState(null);

  useEffect(() => {
    // O navegador nao manda cabecalho em <img>: baixa e mostra
    if (Platform.OS !== 'web') return undefined;
    let url;
    fetch(`${BASE}/${path}`, { headers: authHeader() }).then((r) => r.blob()).then((b) => { url = URL.createObjectURL(b); setUri(url); });
    return () => url && URL.revokeObjectURL(url);
  }, [path]);

  const source = Platform.OS === 'web' ? (uri ? { uri } : undefined) : { uri: `${BASE}/${path}`, headers: authHeader() };
  return <Image source={source} style={style} resizeMode={resizeMode} />;
}

export default function RemotePhotos({ photos }) {
  const [open, setOpen] = useState(null);
  if (!photos.length) return null;

  return (
    <View style={styles.row}>
      {photos.map((p, i) => (
        <Pressable key={p.id} onPress={() => setOpen(p)} accessibilityLabel={`Ampliar foto ${i + 1}`}>
          <Photo path={p.path} style={styles.thumb} />
        </Pressable>
      ))}
      <Modal visible={!!open} transparent animationType="fade" onRequestClose={() => setOpen(null)}>
        <Pressable style={styles.backdrop} onPress={() => setOpen(null)} accessibilityLabel="Fechar foto">
          {open && <Photo path={open.path} style={styles.full} resizeMode="contain" />}
        </Pressable>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 8 },
  thumb: { width: 96, height: 96, borderRadius: 10, backgroundColor: '#8884' },
  backdrop: { flex: 1, backgroundColor: 'rgba(0,0,0,0.92)', justifyContent: 'center', padding: 12 },
  full: { width: '100%', height: '100%' },
});
