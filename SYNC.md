# Synchronisation locale

Le script `scripts/sync-from-origin.sh` importe les commits de `origin/main` dans ce checkout. Il est lancé par un timer systemd utilisateur toutes les cinq minutes.

La synchronisation est volontairement en avance rapide uniquement. Si des modifications suivies, des fichiers non suivis ou un historique divergent sont détectés, le script ne fusionne rien et n’efface rien. Il ne pousse jamais de commits vers GitHub. Consulte le journal avec :

```sh
systemctl --user status quizzeo-sync.timer
journalctl --user -u quizzeo-sync.service
```

Les buffers non enregistrés dans l’éditeur ne sont pas visibles par Git. Enregistre ou ferme les fichiers avant qu’un commit distant susceptible de les modifier soit importé.

## Installation locale

Les unités systemd sont propres à ce poste et pointent vers `/opt/lampp/htdocs/php-intro/Quizzeo`. Pour les réinstaller :

```sh
systemctl --user daemon-reload
systemctl --user enable --now quizzeo-sync.timer
```