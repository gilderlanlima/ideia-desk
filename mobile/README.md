# Ideia Desk no celular

Aplicativo nativo para iPhone e Android (Expo, React Native e React Native Paper). Usa a API do Ideia Desk (`/api`).

## Testar no seu celular

1. Instale o app **Expo Go** (App Store ou Play Store).
2. No computador, na pasta `mobile`: `npm install` e depois `npx expo start`.
3. Com o celular na mesma rede Wi-Fi, leia o QR Code (no iPhone, pela câmera).

O endereço da API está em `app.json` (`expo.extra.apiUrl`). Para apontar para outro servidor sem editar:
`EXPO_PUBLIC_API_URL=https://seu-endereco npx expo start`.

## Endereço do seu servidor

Antes de gerar o app, troque `expo.extra.apiUrl` em `app.json` pelo endereço do seu Ideia Desk, com `https://`.

## Gerar o instalável

Feito na nuvem pelo EAS, sem precisar de Mac: `npx eas-cli build --platform android` ou `--platform ios`.

Para publicar nas lojas são necessárias uma conta Apple Developer (anuidade) e uma conta Google Play Console (taxa única).

## O que tem

Entrada com token guardado no cofre do aparelho, chamados (lista, filtros, abertura com foto e urgência, conversa, atendimento), equipamentos com AnyDesk e TeamViewer, troca de senha e modo claro/escuro.

Ainda não tem: notificações push, rascunho sem internet e cadastro de lojas e usuários (use o site).
