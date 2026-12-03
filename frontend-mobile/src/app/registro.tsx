import { useState } from 'react';
import { StyleSheet, View } from 'react-native';
import { Button } from '@/components/Button';
import { Notice } from '@/components/Feedback';
import { Field } from '@/components/Field';
import { FormBody, Header } from '@/components/Screen';
import { useAuth } from '@/context/AuthContext';
import { ApiError, errorMessage } from '@/services/api';
import { colors } from '@/theme';
import type { RegisterInput } from '@/types/auth';

const empty: RegisterInput = { first_name: '', last_name: '', email: '', password: '', password_confirmation: '' };
type Errors = Partial<Record<keyof RegisterInput, string>>;

function validate(form: RegisterInput): Errors {
  const errors: Errors = {};
  if (!form.first_name.trim()) errors.first_name = 'Escribe tu nombre.';
  if (!form.last_name.trim()) errors.last_name = 'Escribe tu apellido.';
  if (!/^\S+@\S+\.\S+$/.test(form.email.trim())) errors.email = 'Escribe un correo válido, como nombre@correo.com.';
  if (form.password.length < 8) errors.password = 'Usa al menos 8 caracteres.';
  else if (form.password !== form.password_confirmation) errors.password_confirmation = 'Las contraseñas no coinciden.';

  return errors;
}

export default function Register() {
  const { register } = useAuth();
  const [form, setForm] = useState(empty);
  const [errors, setErrors] = useState<Errors>({});
  const [notice, setNotice] = useState('');
  const [busy, setBusy] = useState(false);

  const field = (name: keyof RegisterInput) => ({
    value: form[name],
    error: errors[name],
    onChangeText: (value: string) => {
      setForm((current) => ({ ...current, [name]: value }));
      setErrors((current) => ({ ...current, [name]: undefined }));
    },
  });

  const submit = async () => {
    const found = validate(form);
    setErrors(found);
    setNotice('');
    if (Object.keys(found).length) return;
    setBusy(true);
    try {
      await register({ ...form, first_name: form.first_name.trim(), last_name: form.last_name.trim(), email: form.email.trim() });
    } catch (issue) {
      const fields = issue instanceof ApiError ? issue.fields : {};
      setErrors(Object.fromEntries(Object.entries(fields).map(([name, messages]) => [name, messages[0]])));
      if (!Object.keys(fields).length) setNotice(errorMessage(issue));
      setBusy(false);
    }
  };

  return (
    <View style={styles.screen}>
      <Header title="Crea tu cuenta" />
      <FormBody>
        {!!notice && <Notice text={notice} />}
        <Field label="Nombre" {...field('first_name')} autoComplete="given-name" textContentType="givenName" autoCapitalize="words" />
        <Field label="Apellido" {...field('last_name')} autoComplete="family-name" textContentType="familyName" autoCapitalize="words" />
        <Field label="Correo electrónico" {...field('email')} keyboardType="email-address" autoCapitalize="none" autoCorrect={false} autoComplete="email" textContentType="username" />
        <Field label="Contraseña" {...field('password')} hint="Al menos 8 caracteres" secureTextEntry autoComplete="new-password" textContentType="newPassword" />
        <Field label="Repite la contraseña" {...field('password_confirmation')} secureTextEntry autoComplete="new-password" textContentType="newPassword" returnKeyType="go" onSubmitEditing={() => { void submit(); }} />
        <Button variant="primary" label="Crear cuenta" busy={busy} onPress={() => { void submit(); }} />
      </FormBody>
    </View>
  );
}

const styles = StyleSheet.create({ screen: { flex: 1, backgroundColor: colors.page } });
