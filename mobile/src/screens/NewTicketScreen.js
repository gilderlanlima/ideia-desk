import { useEffect, useState } from 'react';
import { Button, HelperText, SegmentedButtons, Text, TextInput } from 'react-native-paper';
import { api, formWithPhotos } from '../api';
import { useSession } from '../session';
import Photos from '../components/Photos';
import Select from '../components/Select';
import { Screen } from '../components/ui';

export default function NewTicketScreen({ navigation }) {
  const { me } = useSession();
  const stores = me.companies.filter((c) => c.can_open);
  const [company, setCompany] = useState(stores.length === 1 ? stores[0].id : null);
  const [category, setCategory] = useState(null);
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [urgent, setUrgent] = useState('0');
  const [photos, setPhotos] = useState([]);
  const [machines, setMachines] = useState([]);
  const [machine, setMachine] = useState(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    setMachine(null);
    setMachines([]);
    if (company) api(`equipment?company_id=${company}`).then((r) => setMachines(r.data.filter((e) => e.status !== 'baixado'))).catch(() => {});
  }, [company]);

  const submit = async () => {
    setBusy(true);
    setError('');
    try {
      const body = await formWithPhotos({ company_id: company, title, description, urgent: urgent === '1', equipment_id: machine, category_id: category }, photos);
      const result = await api('tickets', { method: 'POST', body });
      navigation.replace('Ticket', { id: result.id });
    } catch (e) {
      setError(e.message);
      setBusy(false);
    }
  };

  return (
    <Screen>
      {stores.length > 1 && <Select label="Loja" value={company} onChange={setCompany} options={stores.map((c) => ({ value: c.id, label: c.name }))} />}
      <Select label="Categoria" value={category} onChange={setCategory}
        options={[{ value: null, label: 'Não sei' }, ...(me.options.categories || [])]} />
      <TextInput mode="outlined" label="Título" placeholder="Ex.: Impressora do caixa não imprime" value={title} onChangeText={setTitle} maxLength={180} />
      <TextInput mode="outlined" label="Descrição" placeholder="O que aconteceu? Desde quando?" value={description} onChangeText={setDescription} multiline numberOfLines={6} style={{ minHeight: 130 }} />
      {machines.length > 0 && (
        <Select label="Equipamento" value={machine} onChange={setMachine}
          options={[{ value: null, label: 'Não sei / não se aplica' }, ...machines.map((e) => ({ value: e.id, label: e.sector ? `${e.name} · ${e.sector}` : e.name }))]} />
      )}
      <Photos photos={photos} onChange={setPhotos} />
      <Text variant="labelLarge">É urgente?</Text>
      <SegmentedButtons value={urgent} onValueChange={setUrgent}
        buttons={[{ value: '0', label: 'Não', icon: 'clock-outline' }, { value: '1', label: 'Sim, urgente', icon: 'alert' }]} />
      {!!error && <HelperText type="error">{error}</HelperText>}
      <Button mode="contained" onPress={submit} loading={busy} disabled={busy || !company || !title.trim() || !description.trim()} contentStyle={{ height: 52 }}>
        Enviar chamado
      </Button>
    </Screen>
  );
}
