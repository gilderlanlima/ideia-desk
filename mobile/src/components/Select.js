import { useState } from 'react';
import { ScrollView, View } from 'react-native';
import { Button, Dialog, Portal, RadioButton } from 'react-native-paper';

export default function Select({ label, value, options, onChange, placeholder = 'Escolha' }) {
  const [open, setOpen] = useState(false);
  const chosen = options.find((o) => o.value === value);

  return (
    <View>
      <Button mode="outlined" icon="chevron-down" contentStyle={{ flexDirection: 'row-reverse', justifyContent: 'space-between' }}
        onPress={() => setOpen(true)} accessibilityLabel={label}>
        {label}: {chosen ? chosen.label : placeholder}
      </Button>
      <Portal>
        <Dialog visible={open} onDismiss={() => setOpen(false)} style={{ maxHeight: '80%', width: '90%', maxWidth: 480, alignSelf: 'center' }}>
          <Dialog.Title>{label}</Dialog.Title>
          <Dialog.ScrollArea>
            <ScrollView>
              {/* Dentro de um Group, o Paper ignora o onPress do item: a escolha tem de vir por aqui */}
              <RadioButton.Group value={String(value ?? '')}
                onValueChange={(picked) => { onChange(options.find((o) => String(o.value ?? '') === picked).value); setOpen(false); }}>
                {options.map((o) => (
                  <RadioButton.Item key={String(o.value)} label={o.label} value={String(o.value ?? '')} />
                ))}
              </RadioButton.Group>
            </ScrollView>
          </Dialog.ScrollArea>
          <Dialog.Actions><Button onPress={() => setOpen(false)}>Fechar</Button></Dialog.Actions>
        </Dialog>
      </Portal>
    </View>
  );
}
