import { useState } from 'react';
import { Image, StyleSheet, View } from 'react-native';
import { Button, HelperText, IconButton } from 'react-native-paper';
import * as ImagePicker from 'expo-image-picker';
import { ImageManipulator, SaveFormat } from 'expo-image-manipulator';

const MAX = 6;

/** Reduz no aparelho antes de enviar: rapido mesmo em 4G. */
async function shrink(asset) {
  const context = ImageManipulator.manipulate(asset.uri);
  if (Math.max(asset.width, asset.height) > 1600) {
    context.resize(asset.width >= asset.height ? { width: 1600 } : { height: 1600 });
  }
  const image = await context.renderAsync();
  const saved = await image.saveAsync({ compress: 0.8, format: SaveFormat.JPEG });
  return { uri: saved.uri };
}

export default function Photos({ photos, onChange }) {
  const [error, setError] = useState('');

  const add = async (fromCamera) => {
    setError('');
    try {
      if (fromCamera) {
        const permission = await ImagePicker.requestCameraPermissionsAsync();
        if (!permission.granted) {
          setError('Libere o acesso à câmera nos ajustes do aparelho.');
          return;
        }
      }
      const result = fromCamera
        ? await ImagePicker.launchCameraAsync({ quality: 1 })
        : await ImagePicker.launchImageLibraryAsync({ quality: 1, allowsMultipleSelection: true, selectionLimit: MAX - photos.length });
      if (result.canceled) return;
      const ready = await Promise.all(result.assets.map(shrink));
      onChange([...photos, ...ready].slice(0, MAX));
    } catch {
      setError('Não foi possível usar essa foto.');
    }
  };

  return (
    <View style={{ gap: 8 }}>
      <View style={styles.row}>
        <Button mode="contained-tonal" icon="camera" onPress={() => add(true)} disabled={photos.length >= MAX}>Tirar foto</Button>
        <Button mode="outlined" icon="image-multiple" onPress={() => add(false)} disabled={photos.length >= MAX}>Galeria</Button>
      </View>
      {photos.length > 0 && (
        <View style={styles.row}>
          {photos.map((photo, index) => (
            <View key={photo.uri}>
              <Image source={{ uri: photo.uri }} style={styles.thumb} accessibilityLabel={`Foto ${index + 1}`} />
              <IconButton icon="close" mode="contained" size={14} style={styles.remove} accessibilityLabel={`Tirar a foto ${index + 1}`}
                onPress={() => onChange(photos.filter((_, i) => i !== index))} />
            </View>
          ))}
        </View>
      )}
      {!!error && <HelperText type="error">{error}</HelperText>}
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  thumb: { width: 88, height: 88, borderRadius: 10 },
  remove: { position: 'absolute', top: -6, right: -6, margin: 0 },
});
