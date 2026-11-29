<?php
$md = file_get_contents('c:\laragon\www\oaat\Implémentation_Actualités.md');
$md = str_replace('- [ ] Créer les partials `_actualites_*`', '- [✓] Créer les partials `_actualites_*`', $md);
$md = str_replace('- [ ] Créer la page `pages/actualites-index.blade.php`', '- [✓] Créer la page `pages/actualites-index.blade.php`', $md);
$md = str_replace('- [ ] Ajouter le champ `#cpi` dans le layout (copie lien)', '- [✓] Ajouter le champ `#cpi` dans la page (copie lien)', $md);
$md = str_replace('- [ ] Tests fonctionnels', '- [ ] Tests fonctionnels (à faire)', $md);
file_put_contents('c:\laragon\www\oaat\Implémentation_Actualités.md', $md);
echo 'Checklist OK\n';