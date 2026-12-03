import { useRef, useState, type ComponentRef } from 'react';
import { StyleSheet, View, type TextInput } from 'react-native';
import { router } from 'expo-router';
import { Button } from '@/components/Button';
import { Notice } from '@/components/Feedback';
import { Field } from '@/components/Field';
import { FormBody } from '@/components/Screen';
import { Text } from '@/components/Text';
import { Wordmark } from '@/components/Wordmark';
import { useAuth } from '@/context/AuthContext';
import { errorMessage } from '@/services/api';
import { space } from '@/theme';

export default function Login() {
  const { login } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const passwordInput = useRef<ComponentRef<typeof TextInput>>(null);

  const submit = async () => {
    if (!email.trim() || !password) {
      setError('Escribe tu correo y tu contraseña.');
      return;
    }
    setBusy(true);
    setError('');
    try {
      await login(email.trim(), password);
    } catch (issue) {
      setError(errorMessage(issue));
      setBusy(false);
    }
  };

  return (
    <FormBody centered>
      <View style={styles.head}>
        <Wordmark />
        <Text variant="title" accessibilityRole="header">Inicia sesión para ver</Text>
      </View>
      {!!error && <Notice text={error} />}
      <Field
        label="Correo electrónico" value={email} onChangeText={setEmail} keyboardType="email-address" autoCapitalize="none"
        autoCorrect={false} autoComplete="email" textContentType="username" returnKeyType="next" submitBehavior="submit"
        onSubmitEditing={() => passwordInput.current?.focus()}
      />
      <Field
        ref={passwordInput} label="Contraseña" value={password} onChangeText={setPassword} secureTextEntry
        autoComplete="current-password" textContentType="password" returnKeyType="go" onSubmitEditing={() => { void submit(); }}
      />
      <View style={styles.actions}>
        <Button variant="primary" label="Iniciar sesión" busy={busy} onPress={() => { void submit(); }} />
        <Button label="Crear una cuenta" onPress={() => router.push('/registro')} />
      </View>
    </FormBody>
  );
}

const styles = StyleSheet.create({ head: { gap: space.md }, actions: { gap: space.md } });
