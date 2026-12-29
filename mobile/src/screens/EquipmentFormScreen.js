import { useState } from 'react';
import { Button, HelperText, TextInput } from 'react-native-paper';
import { api } from '../api';
import { useSession } from '../session';
import Select from '../components/Select';
import { Screen } from '../components/ui';

const FIELDS = [
  ['name', 'Nome da máquina'], ['sector', 'Setor (ex.: Caixa)'], ['user_name', 'Quem usa'],
  ['anydesk', 'Código AnyDesk'], ['teamviewer', 'ID TeamViewer', 'number-pad'], ['ip', 'IP na rede'],
  ['brand', 'Marca'], ['model', 'Modelo'], ['serial', 'Número de série'], ['asset_tag', 'Patrimônio'], ['os', 'Sistema operacional'], ['notes', 'Observações'],
];

export default function EquipmentFormScreen({ route, navigation }) {
  const item = route.params?.item;
  const { me } = useSession();
  const stores = me.companies.filter((c) => c.can_manage_equipment);
  const [values, setValues] = useState(() => item ?? { company_id: stores.length === 1 ? stores[0].id : null, type: 'computador', status: 'em_uso' });
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const set = (key) => (value) => setValues((old) => ({ ...old, [key]: value }));

  const save = async () => {
    setBusy(true);
    setError('');
    try {
      const body = Object.fromEntries(['company_id', 'type', 'status', ...FIELDS.map(([key]) => key)].map((key) => [key, values[key] || null]));
      await api(item ? `equipment/${item.id}` : 'equipment', { method: item ? 'PATCH' : 'POST', body });
      navigation.goBack();
    } catch (e) {
      setError(e.message);
      setBusy(false);
    }
  };

  return (
    <Screen>
      {!item && <Select label="Loja" value={values.company_id} onChange={set('company_id')} options={stores.map((c) => ({ value: c.id, label: c.name }))} />}
      <Select label="Tipo" value={values.type} onChange={set('type')} options={me.options.equipment_types} />
      <Select label="Situação" value={values.status} onChange={set('status')} options={me.options.equipment_statuses} />
      {FIELDS.map(([key, label, keyboard]) => (
        <TextInput key={key} mode="outlined" label={label} value={values[key] ?? ''} onChangeText={set(key)} keyboardType={keyboard || 'default'}
          multiline={key === 'notes'} autoCorrect={false} />
      ))}
      <HelperText type="info">Guarde só os códigos. Não anote senhas de acesso remoto.</HelperText>
      {!!error && <HelperText type="error">{error}</HelperText>}
      <Button mode="contained" onPress={save} loading={busy} disabled={busy || !values.company_id || !values.name} contentStyle={{ height: 50 }}>Salvar</Button>
    </Screen>
  );
}
