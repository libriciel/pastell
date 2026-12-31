# Changelog

## [5.0.15] - 2027-01-04

### Ajouts

- Commande `app:user:invalidate-password` pour invalider le mot de passe, les sessions (et optionnellement les jetons
  API) d'un utilisateur, des utilisateurs d'une entité (et de ses entités filles) ou de tous les utilisateurs #2659

### Évolutions

- Configuration de la page de connexion : une configuration qui n'est pas un JSON valide est refusée #2653
- Logique métier de `UtilisateurControler` déplacée dans des services #2655
- Logique métier du `RecipientController` du mail sécurisé déplacée dans des services #2656
- Envoi de fichier par morceaux : la gestion des morceaux est centralisée dans `ChunkUploader::receiveChunk()` #2656
- Logique métier de `EntiteControler` et `EntiteAPIController` déplacée dans des services #2660
- Import de collectivités, suppression d'entité et import/export de configuration : les erreurs (fichier
  incorrect, mot de passe invalide ou expiré, entité non supprimable) sont affichées avec leur cause au lieu d'une
  page d'erreur ou d'un message générique #2660
- Logique métier de `DocumentAPIController` déplacée dans des services #2648
- Logique métier de `UtilisateurAPIController` déplacée dans des services #2664
- `MailsecManager` découpé dans les services `MailsecAccessService`, `MailsecReceiptService` et
  `MailsecResponseService` #2661
- Envoi de fichier par morceaux : l'interface web, le mail sécurisé et l'API passent par le même service
  `DonneesFormulaireChunkUploadService` ; depuis l'interface web et l'API, l'ajout est journalisé, et les actions
  onchange d'un connecteur sont aussi exécutées depuis l'API #2662
- API : l'ajout d'un fichier sur un dossier, et l'envoi d'un fichier par morceaux sur un connecteur, renvoient les
  erreurs des actions onchange dans `onchange_error_list` #2662
- Logique métier de `RoleControler` déplacée dans `RoleService` #2665
- Logique métier de `UtilisateurRoleAPIController` déplacée dans `RoleDelegationService` : l'interface web et l'API
  appliquent les mêmes contrôles à l'ajout et au retrait d'un rôle (utilisateur et rôle existants, rôle délégable)
  #2668
- Logique métier de `ConnecteurControler` déplacée dans des services #2666
- Logique métier de `ConnecteurAPIController` déplacée dans des services : l'interface web et l'API appliquent les
  mêmes contrôles à l'exécution d'une action, à la création d'un connecteur, à la modification de son libellé et à la
  consultation de ses données externes #2670
- Interface web : le libellé est obligatoire à la création d'un connecteur, comme dans l'API #2670
- Logique métier de `MailSecControler` (carnet d'adresses) déplacée dans les services `AnnuaireContactService`,
  `AnnuaireGroupeService`, `AnnuaireRoleService` et `AnnuaireSuggestionService` #2671
- Logique métier de `FluxControler` déplacée dans des services #2669
- Logique métier de `AideControler` déplacée dans `HelpContentService` #2672

### Corrections

- Connexion externe : le message d'erreur d'un login inconnu inversait le login et le système d'authentification #2658
- API : la modification d'un utilisateur de type API échouait faute d'adresse email #2664
- API : la modification d'un utilisateur identifié par son seul login (`PATCH /utilisateur`) échouait #2667
- Interface web : la création d'un jeton vérifie désormais le nom et la date d'expiration, comme l'API #2664
- API : un morceau de fichier invalide envoyé sur `/chunk` renvoie une erreur 400 au lieu d'un succès #2656
- Envoi de fichier par morceaux : l'envoi sur un champ qui n'est pas un champ fichier est refusé #2656
- Détail d'une entité : le centre de gestion n'était jamais affiché sous forme de lien #2660
- Import CSV : la liste des centres de gestion était vide à l'ouverture de l'onglet par défaut, et l'import des grades
  ne revenait pas sur l'onglet « grades » #2660
- API : à la création ou à la modification d'une entité, un paramètre `entite_mere` ou `centre_de_gestion` qui n'est
  pas un identifiant d'entité est refusé avec un message explicite au lieu d'une erreur interne #2660
- Passage d'un dossier en erreur fatale (`fatal-error`) : ses travaux programmés ne sont plus supprimés lorsque
  l'action échoue, et le sont désormais aussi via l'API #2648
- API : un fichier dont le nom est vide ou vaut « 0 » peut désormais être téléchargé #2648
- Récupération des réponses de la préfecture (S2low) : un échec de téléchargement ne crée plus de dossier vide #2663
- Récupération des réponses de la préfecture (S2low) : une réponse sans identifiant unique d'acte ne crée plus de
  dossier vide et ne bloque plus les suivantes #2663
- Tâches automatiques : l'arrêt d'un worker sur une erreur PHP est désormais journalisé #2663
- API : l'ajout d'un fichier renvoie désormais une erreur lorsque le fichier n'a pas pu être ajouté (par exemple si
  une action est déjà en cours sur le dossier) #2648
- API : la modification d'une donnée externe transmettait un nom de champ erroné à l'action de choix #2648
- API : un identifiant d'entité, un numéro de fichier ou un paramètre de dossier mal typé est refusé avec une erreur 400
  ou 404 au lieu d'une erreur interne #2670
- API : l'envoi d'un fichier par morceaux sur un connecteur enregistrait l'identifiant de l'utilisateur à la place de
  celui de l'entité dans l'historique du connecteur #2662
- Envoi de fichier par morceaux depuis l'interface web : une erreur est renvoyée lorsque le fichier n'a pas pu être
  ajouté (par exemple si une action est déjà en cours sur le dossier) #2662
- Envoi de fichier par morceaux depuis l'interface web et le mail sécurisé : un nom de fichier vide, `.` ou `..` est
  refusé, comme dans l'API #2662
- API : l'ajout d'un fichier sur un champ qui n'est pas un champ fichier est refusé ; un champ absent de la définition
  reste accepté #2662
- Interface web : l'ajout ou le retrait d'un rôle pour un utilisateur ou un rôle inexistant affiche un message
  d'erreur au lieu d'être effectué ou d'afficher un message incomplet #2668
- API : le rôle « aucun droit » peut être retiré d'un utilisateur, comme dans l'interface web #2668
- Interface web : l'ajout d'un rôle ne propose que les entités sur lesquelles on peut modifier les utilisateurs #2668
- Connecteur : le téléchargement d'un fichier absent affiche une erreur au lieu d'un fichier vide #2666
- API : les actions d'un connecteur global qui n'a pas de définition pour les entités (par exemple l'horodateur
  interne) peuvent être exécutées au lieu de renvoyer « Impossible de trouver le connecteur » #2670
- API : un fichier de connecteur dont le nom vaut « 0 » peut désormais être téléchargé #2670
- API : la consultation des données externes d'un connecteur exige le droit d'édition sur les connecteurs, comme dans
  l'interface web #2670
- API : le libellé d'un connecteur peut valoir « 0 », comme dans l'interface web #2670
- API : l'envoi par morceaux d'un fichier de connecteur sans nom de champ est refusé #2670
- API : une valeur non numérique du paramètre `global` à la création d'un connecteur renvoie une erreur 400 au lieu
  d'une erreur interne #2670
- API : un identifiant, un numéro de fichier ou un paramètre de connecteur mal typé est refusé avec une erreur 400 ou
  404 au lieu d'une erreur interne #2670
- Carnet d'adresses : l'affichage d'un groupe ou d'un contact inexistant affiche un message d'erreur au lieu d'une page
  incomplète #2671
- Carnet d'adresses : retirer des contacts d'un groupe sans en sélectionner affiche un message d'erreur au lieu d'une
  confirmation #2671
- Journal des modifications d'une extension : les balises de titre du HTML généré étaient mal fermées #2672

### Dépréciations

- Méthodes de `PastellControler` dépréciées #2653 :
  - `getEntiteSQL()` au profit de `EntityInfoService`, `EntityHierarchyService` et `EntityUpdateService`
  - `getConnecteurEntiteSQL()` au profit de `ConnecteurInfoService`
  - `getWorkerSQL()` au profit de `WorkerManagementService`
  - `getUtilisateur()` au profit de `UserInfoService`, `UserUpdateService` et `UtilisateurListService`
  - `getDocumentSQL()` au profit de `DocumentInfoService`
  - `getRoleSQL()` au profit de `RoleService`
  - `getFluxEntiteSQL()` au profit de `FluxConnecteurListService` et `ConnecteurInfoService`
- Méthode `getSQLQuery()` de `PastellControler` dépréciée au profit de `getInstance()` sur la classe SQL voulue #2653
- Méthode `getExtensionSQL()` de `PastellControler` dépréciée au profit de `Extensions` #2653
- Méthode `getLoginPageConfiguration()` de `PastellControler` dépréciée au profit du service
  `LoginPageConfigurationService` #2653
- Classe `AdminControler` et ses méthodes `createAdmin()`, `fixDroit()` et `createOrUpdateAdmin()` dépréciées au
  profit du service `AdminUserService` #2657
- Méthode `downloadAll()` de `DonneesFormulaireControler` dépréciée au profit du service
  `DonneesFormulaireFileService` #2652
- Méthodes `apiExternalConnexion()` et `connexionActionRedirect()` de `ConnexionControler` dépréciées au profit des
  services `ExternalAuthenticationService` et `UserLoginService` #2658
- Méthode `isFieldExposed()` de `MailsecManager` dépréciée au profit du service `MailsecFileService` #2656
- Méthode `checkRecipientAccess()` de `MailsecManager` dépréciée au profit de
  `MailsecAccessService::peekMailsecInfo()` #2656
- Classe `MailsecManager` dépréciée #2661 :
  - `getMailsecInfo()`, `peekMailsecInfo()` et `verifyPassword()` au profit de `MailsecAccessService`
  - `generateReceipt()` et `updateReceipt()` au profit de `MailsecReceiptService`
  - `checkResponseCanBeEdited()`, `createDocumentResponse()` et `validateResponse()` au profit de
    `MailsecResponseService`
- Méthodes `setRequest()`, `getUploadChunkDirectory()`, `getConfig()`, `getRequest()` et `uploadChunk()` de
  `ChunkUploader` dépréciées au profit de `ChunkUploader::receiveChunk()` #2656
- Méthodes `detailEntite()` et `listEntite()` de `EntiteControler` dépréciées au profit de `detailAction()` #2660
- Méthode `hasManyCollectivite()` de `EntiteControler` dépréciée au profit de
  `UtilisateurEntiteService::hasSeveralEntities()` #2660
- Méthodes `getAll()`, `externalDataAction()`, `patchExternalData()`, `getFichier()`, `postFile()`,
  `receiveFileAction()`, `actionAction()` et `postChunk()` de `DocumentAPIController` dépréciées au profit de `get()`,
  `post()` et `patch()` #2648
- Méthodes `addSeveralAction()` et `deleteSeveralAction()` de `UtilisateurRoleAPIController` dépréciées au profit
  de `compatV1Edition()` #2668
- Méthode `getConnecteurDefinitionFile()` de `ConnecteurControler` dépréciée au profit du service
  `ConnecteurDefinitionService` #2666
- Méthodes `listAllConnecteur()`, `detail()`, `getExternalData()`, `patchExternalData()`, `readFichier()`,
  `patchContent()`, `postFile()`, `postAction()` et `postChunk()` de `ConnecteurAPIController` dépréciées au profit de
  `get()`, `post()` et `patch()` #2670
- Méthode `getFichier()` de `ConnecteurAPIController` dépréciée au profit du service `ConnecteurFileService` et
  méthode `checkedConnecteur()` au profit de `ConnecteurInfoService::getInfoForEntity()` #2670
- Méthode `deleteAllGroupFromContact()` de `AnnuaireGroupeSQL` dépréciée au profit de `deleteFromAllGroupes()` #2671
- Méthode `hasInheritanceAllFlux()` de `FluxEntiteHeritageSQL` dépréciée au profit du service `FluxInheritanceService`
  #2669

### Sécurité

- Faille de contrôle d'accès sur l'ajout de fichier à la réponse d'un mail sécurisé
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2656
- Faille de contrôle d'accès sur la liste des entités
  (CVSS 3.1 - criticité FAIBLE - CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:U/C:L/I:N/A:N) #2660
- Divulgation d'information dans le détail d'un dossier via l'API
  (CVSS 4.2 - criticité MOYENNE - CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:U/C:L/I:L/A:N) #2648
- Renforcement des contrôles sur la modification d'un dossier via l'API
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2648
- Faille de contrôle d'accès sur l'envoi de fichier par morceaux depuis l'interface web : champ non modifiable ou
  dossier qui ne peut plus être modifié
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2662
- Faille de contrôle d'accès sur l'ajout et le retrait des rôles d'un utilisateur depuis l'interface web
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2668
- Faille de contrôle d'accès sur la création d'un connecteur global ou d'un connecteur de l'entité racine depuis
  l'interface web
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2666
- Faille de contrôle d'accès sur le téléchargement d'un fichier de connecteur via l'API : le droit d'édition sur les
  connecteurs est désormais exigé, comme dans l'interface web
  (CVSS 6.5 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N) #2670
- Faille de contrôle d'accès sur la gestion du carnet d'adresses depuis l'interface web
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2671
- Divulgation d'information dans le carnet d'adresses depuis l'interface web
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:L/I:N/A:N) #2671
- Faille XSS sur les formulaires réaffichés après une erreur : carnet d'adresses, entité et changement d'email
  (CVSS 3.7 - criticité FAIBLE - CVSS:3.1/AV:N/AC:H/PR:L/UI:R/S:U/C:L/I:L/A:N) #2671
- Faille XSS sur les pages d'association des connecteurs
  (CVSS 5.4 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:N/UI:R/S:U/C:L/I:L/A:N) #2669
- Faille SSRF
  (CVSS 7.2 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:H/I:H/A:H) #2678
- Faille XSRF
  (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:N/UI:R/S:U/C:N/I:H/A:H) #2676
- Faille de traversée de répertoire
  (CVSS 7.2 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:H/I:H/A:H) #2677

## [5.0.14] - 2026-12-07

### Corrections

- Envoi d'un acte à S²low : les caractères typographiques de l'objet ne sont plus remplacés par « ? » #2630
- L'API de consultation des rôles d'un utilisateur renvoyait dans le champ `droits` l'ensemble des droits de
  l'utilisateur au lieu des seuls droits du rôle #2635
- Télétransmission par lot : seul le premier dossier passait dans l'état « Tentative de télétransmission sur le TDT »
  #2647
- Correction d'une erreur fatale lors de la consultation d'un mail sécurisé avec mot de passe #2640
- Le vhost pastell est désormais le vhost par défaut #2603

### Dépréciations

- Paramètre `file_name` contenant un chemin dans les API d'envoi de fichier des dossiers et des connecteurs : seul
  le nom de base est conservé ; un tel paramètre sera refusé en 6.0 #2650
- Méthodes `removeEntite()`, `getEntiteFromData()`, `getDenomination()`, `getCDG()`, `getSiren()`,
  `getExtendedInfo()`, `getFilleInfoNavigation()`, `getAncetreNav()`, `getAncetreId()`, `getAllChildren()`,
  `getTreeEntity()`, `updateAncestor()` et `updateAllAncestors()` de `EntiteSQL` dépréciées au profit des services `EntityInfoService`,
  `EntityHierarchyService` et `EntiteDeletionService` #2627
- Service `EntityUtilitiesService` déprécié au profit de `RootEntity::addDenomination()` #2627
- Constantes `TYPE_COLLECTIVITE`, `TYPE_CENTRE_DE_GESTION`, `ENTITE_RACINE_DENOMINATION` et `ID_E_ENTITE_RACINE` de
  `EntiteSQL` dépréciées au profit de l'enum `EntityType` et de la classe `RootEntity` #2627
- Méthodes `getAllType()`, `getNom()`, `isActive()` et `isCDG()` de `EntiteSQL` dépréciées au profit de l'enum
  `EntityType` et du service `EntityInfoService` #2627
- Méthodes `getAllWithSameType()`, `getConnecteurId()`, `setInheritance()`, `setInheritanceAllFlux()` et
  `toogleInheritance()` de `FluxEntiteHeritageSQL` dépréciées au profit du service `FluxInheritanceService` #2628
- Méthode `getConnectorForFlux()` de `FluxControler` dépréciée au profit du service `FluxConnecteurListService` #2628
- Méthodes `getChaineHerited()` et `getFromNomDenomination()` de `AnnuaireRoleSQL` et `AnnuaireGroupeSQL` dépréciées
  au profit des services `AnnuaireRoleService` et `AnnuaireGroupeService` #2634
- Méthodes `setPassword()`, `verifPassword()`, `create()`, `setCertificat()` et `getUserFromData()` de `UtilisateurSQL`
  dépréciées au profit des services `UserPasswordService`, `UserCreationService`, `UserCertificateService` et
  `UserInfoService` #2632
- Méthode `validMail()` de `UtilisateurSQL` dépréciée car inutilisée #2632
- Méthodes `edit()`, `getDroit()`, `updateDroit()`, `addDroit()`, `getAuthorizedRoleToDelegate()` et
  `getRoleLibelle()` de `RoleSQL` dépréciées au profit des services `RoleService` et `RoleDelegationService` #2635
- Méthodes `add()` et `confirm()` de `UtilisateurNewEmailSQL` dépréciées au profit du service
  `UserEmailChangeService` #2636
- Méthode `getUtilisateurNewEmailSQL()` de `UtilisateurControler` dépréciée au profit du service
  `UserEmailChangeService`, et méthode `getNotificationMail()` dépréciée car inutilisée #2636
- Méthode `getNewId()` et constante `MAX_ESSAI` de `DocumentSQL` dépréciées au profit du service `DocumentIdService`
  #2642
- Méthodes `getIdFromTitre()` et `getIdFromEntiteAndTitre()` de `DocumentSQL` dépréciées car inutilisées #2642
- Méthode `createJob()` de `JobQueueSQL` dépréciée au profit du service `JobCreationService`, et méthode
  `getJobLock()` dépréciée car inutilisée #2643
- Méthode `getUsedByConnecteurIfUnique()` de `FluxEntiteSQL` dépréciée au profit du service
  `ConnecteurAssociationService` #2644
- Méthode `edit()` de `ConnecteurEntiteSQL` dépréciée au profit du service `ConnecteurModificationService` #2645
- Méthodes `getDisponibleUsed()`, `getDisponibleUsedLocal()`, `getOne()`, `getAllId()` et `listNotUsed()` de
  `ConnecteurEntiteSQL` dépréciées car inutilisées #2645
- Méthode `add()` de `AgentSQL` dépréciée au profit du service `AgentImportService` #2646
- Méthode `reindex()` de `DocumentControler` dépréciée au profit du service `DocumentReindexService`, et méthodes
  `fixModuleChamps()` et `bulkModification()` dépréciées car inutilisées #2647
- Méthode `chunkUploadAction()` de `DocumentControler` dépréciée au profit de
  `DonneesFormulaireControler::chunkUploadAction()` #2647

### Sécurité

- Faille de contrôle d'accès sur la consultation et le téléchargement des certificats utilisateur
  (CVSS 3.1 - criticité BASSE - CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:U/C:L/I:N/A:N) #2617
- Renforcement du contrôle d'accès sur la page de confirmation d'une action sur un dossier
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:L/I:N/A:N) #2647
- Renforcement des contrôles au retour d'une télétransmission par lot
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2647
- Failles de traversée de chemin
  (CVSS 7.2 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:H/I:H/A:H) #2649
- Faille de traversée de chemin
  (CVSS 8.5 - criticité HAUTE - CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:C/C:H/I:H/A:H) #2650

## [5.0.13] - 2026-11-12

### Dépréciations

- Classe `DocumentEmail` dépréciée au profit de `DocumentEmailSQL` et des services `DocumentEmailService` et
  `DocumentEmailReadService` #2610
- Classe `DocumentActionEntite` dépréciée au profit de `DocumentActionEntiteSQL` et des services `DocumentEntiteService`
  et `DocumentSearchService` #2618
- Classe `UsersToken` dépréciée au profit de `UserTokenService` #2621
- Classe `ConnecteurDisponible` dépréciée au profit du service `ConnecteurAvailabilityService` #2622
- Classe `TableCheck` dépréciée au profit de `SQLQuery::getTablesMarkedAsCrashed()` #2623
- Classe `UtilisateurRoleCache` dépréciée au profit de `UtilisateurRoleCacheService` #2624
- Classe `ConnecteurFrequence` et méthodes associées de `ConnecteurFrequenceSQL`, `JobManager` et `DaemonControler`
  dépréciées au profit de `ConnecteurFrequenceData` et du service `ConnecteurFrequenceService` #2625

### Sécurité

- [CVE-2026-119618](https://www.cve.org/CVERecord?id=CVE-2026-119618) (criticité CRITIQUE)
  Apache HTTP Server: mod_http2: heap corruption and RCE in assign_headers #2631

## [5.0.12] - 2026-11-02

### Évolutions

- Passage à Symfony 7.4 #2606

### Corrections

- Les notifications sont supprimées au retrait d'un rôle ou à la modification de ses droits lorsque l'utilisateur n'a
  plus les droits nécessaires #2575

### Dépréciations

- Classe `Journal` et méthodes `getJournal()` dépréciées au profit de `JournalSQL`, `JournalConsultationService`,
  `JournalExportService`, `JournalEntryService` et `JournalEventType` #2595
- Classes `EntiteListe` et `UtilisateurListe` dépréciées au profit de `EntiteSQL`, `UtilisateurSQL` et du service
  `UtilisateurListService` #2601
- Classe `DocumentEntite` dépréciée au profit de `DocumentEntiteSQL` et des services `DocumentRoleService` et
  `DocumentEntiteService` #2611

### Sécurité

- Faille de contrôle d'accès sur la création de connecteur
  (CVSS 7.2 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:H/I:H/A:H) #2612

## [5.0.11] - 2026-10-22

### Corrections

- iparapheur REST : message d'erreur explicite lorsque le fichier signé n'est pas trouvé dans l'archive #2602

### Dépréciations

- Classe `Notification` dépréciée au profit de `NotificationSQL` et des services `NotificationService` et
  `NotificationSubscription` #2582
- Classe `RoleUtilisateur` dépréciée au profit de `UtilisateurRoleSQL` et des services `UtilisateurRoleService`,
  `UtilisateurEntiteService` et `RoleDelegationService` #2594
- `DroitService::getAllDroitEntite()` et `DroitService::getAllDroit()` dépréciées au profit de
  `getUnrestrictedDroitsForEntite()` et `getUnrestrictedDroits()` #2596

### Sécurité

- [CVE-2026-109618](https://github.com/php/php-src/security/advisories/GHSA-w8hw-w9fx-j79w) (criticité CRITIQUE)
  RCE via OOM corruption #2608
- [CVE-2026-109619](https://github.com/php/php-src/security/advisories/GHSA-6wmf-4rv5-p3rp) (criticité CRITIQUE)
  RCE via stale global state #2608

## [5.0.10] - 2026-10-05

### Évolutions

- Accès à la base et logique métier sortis des gabarits vers les contrôleurs ; les vues n'exposent plus `sqlQuery`,
  `objectInstancier` ni `roleUtilisateur` #2569
- Logique de réinitialisation de mot de passe extraite de `ConnexionControler` vers un `PasswordResetService` dédié #2580
- Nouvelle commande `app:workspace:orphan-check` : liste et supprime les fichiers de documents/connecteurs du workspace sans référence en base #2585
- Activation/désactivation d'un utilisateur déléguée à `UserUpdateService` #2581
- Chorus Pro - Cadre réforme septembre 2026 : Le statut « à recycler » n'est plus permis
  (s'il est renseigné malgré tout, il sera traduit en « rejetée » par Chorus Pro) #2467

### Corrections

- Ajout/suppression d'une annexe TdT : les typologies déjà choisies sont conservées #1184
- Harmonisation des pages de confirmation de suppressions #2560
- Expressions Twig : la lecture des attributs d'un noeud XML (`node.attributes.V`) est de nouveau autorisée
  (régression 4.1.22) #2572
- Upload multiple : les fichiers ne sont plus perdus lors d'un ajout en lot #2584
- Mail sécurisé : l'envoi d'un fichier par le destinataire ne régénère plus l'accusé de notification à chaque morceau
  envoyé #2586
- Mail sécurisé : le passage en non reçu n'est plus repoussé par les renvois (régression 5.0.6) #2574
- iparapheur REST : le bordereau de signature n'était pas récupéré lorsque le titre du dossier contenait certains
  caractères (`,` `/` `:` …) ou dépassait 245 caractères #2578
- Le bandeau d'avertissement de faille de sécurité n'est visible que pour les utilisateurs ayant le droit
  `system:lecture` sur l'entité racine #2589

### Dépréciations

- iparapheur REST : la case « Appliquer le multi-document » est dépréciée et sera supprimée en 6.0.0 #2565
  - Lorsqu'elle est cochée, **toutes les annexes** sont envoyées comme documents à signer : il n'est pas possible
    d'avoir à la fois plusieurs documents à signer et de vraies annexes
  - En 6.0.0, les flux studio et `ls-` disposeront d'un nouveau champ distinguant le document principal, les autres
    documents à signer et les annexes
  - **BREAKING** : après la montée en 6.0.0, les connecteurs sur lesquels la case est cochée ne fonctionneront plus de
    la même façon, les annexes seront de nouveau envoyées comme annexes, et non plus comme documents à signer
  - D'ici là, pour faire signer plusieurs documents, il est recommandé d'utiliser le connecteur iparapheur SOAP, dont
    l'option « Appliquer le multi-document » reste inchangée

### Sécurité

- Faille de contrôle d'accès sur le traitement par lot
  (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:H/A:H) #2587
- Faille de contrôle d'accès sur la modification de dossier par l'API
  (CVSS 6.1 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:H/A:L) #2588
- Faille de contrôle d'accès sur le studio
  (CVSS 6.5 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:H/A:L) #2591
- Faille IDOR sur les actions d'un dossier
  (CVSS 7.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:U/C:H/I:H/A:L) #2590
- Faille de traversée de chemin sur le glaneur
  (CVSS 7.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:U/C:H/I:L/A:H) #2592

## [5.0.9] - 2026-09-07

### Ajouts

- Commande `app:database:foreign-key-check` : détecte et nettoie les clés étrangères orphelines dans la base de
  données #2540

### Corrections

- Message d'erreur explicite en cas de zip malformé lors de la génération d'un bordereau SEDA #2539
- Mise à jour du lien "Tester les expressions XPath" dans la documentation des expressions Twig #2532
- Édition des droits d'un rôle : les droits inconnus ne bloquent plus la mise à jour #2532
- Le type de dossier sélectionné était perdu en changeant d'entité depuis `Document/index` #2543
- À chaque exécution de l'action import-facture, le fichier yml de l'instance du connecteur CPP était modifié #2544
- Un connecteur CPP non configuré n'est plus masqué de la liste des associations de connecteurs globaux #2558
- Le container `flow` ne démarrait plus #2545

### Sécurité

- Faille IDOR (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N) #2551
- Faille XSS (CVSS 7.3 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:R/S:U/C:H/I:H/A:N) #2550
- Faille de contrôle d'accès sur la gestion des utilisateurs
  (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N) #2549
- Absence de limitation des tentatives de connexion sur l'authentification LDAP
  (CVSS 6.5 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:L) #2552
- Faille d'exécution de code (CVSS 8.8 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H) #2556
- Faille IDOR sur le mail sécurisé (CVSS 7.5 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N) #2553
- Faille de contrôle d'accès sur la suppression des jetons des utilisateurs web
  (CVSS 3.8 - criticité FAIBLE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:N/I:L/A:L) #2559

## [5.0.8] - 2026-08-03

### Évolutions

- Centralisation des vérifications de droits dans `DroitService` : ajout de l'énumération `DroitType` et des
  méthodes `DroitService::getDroitFor()` et `DroitService::hasDroitFor()` #2491

### Corrections

- Consultation de la réponse d'un mail sécurisé via l'API : droits de lecture vérifiés sur le type de dossier d'origine
  et non plus sur celui de la réponse (ex. `mailsec-bidir:lecture` au lieu de `mailsec-bidir-reponse:lecture`) #2488
- Il manquait le numéro de l'acte pour la recherche avancée de ls-actes #2479

### Dépréciations

- Les méthodes de construction de chaîne de droit sont dépréciées au profit de `DroitService::getDroitFor()` :
  `DroitService::getDroitLecture()`, `DroitService::getDroitEdition()`, `DroitService::getActionPermission()`,
  `RoleUtilisateur::getDroit()`, `RoleUtilisateur::getDroitLecture()`, `RoleUtilisateur::getDroitEdition()` #2491
- Les méthodes de vérification de droit `DroitService::hasDroit()`, `DroitService::hasDroitConnecteurLecture()`,
  `DroitService::hasDroitConnecteurEdition()`, `DroitService::hasConnectorActionPermission()` et
  `DroitService::hasDroitUtilisateurLecture()` sont dépréciées au profit de `DroitService::hasDroitFor()` #2491
- Les méthodes `PastellControler::verifDroit()` et `PastellControler::hasDroit()` sont dépréciées au profit de
  `PastellControler::checkDroitFor()` et `PastellControler::hasDroitFor()` #2510
- Les méthodes intermédiaires de vérification de droit des contrôleurs `PastellControler::hasDroitEdition()`,
  `PastellControler::hasEntiteDroitLecture()`, `PastellControler::hasUtilisateurDroitLecture()`,
  `PastellControler::hasConnecteurDroitLecture()`, `PastellControler::hasConnecteurDroitEdition()` et
  `PastellControler::hasConnectorActionPermission()` sont dépréciées au profit de
  `PastellControler::checkDroitFor()` #2515
- Dépréciation des méthodes de vérification de droit de l'API au profit de leur équivalent `…For()` #2518 :
  `BaseAPIController::checkDroit()` -> `BaseAPIController::checkDroitFor()`
  `BaseAPIController::checkOneDroit()` -> `BaseAPIController::checkOneDroitFor()`
  `BaseAPIController::hasOneDroit()` -> `BaseAPIController::hasOneDroitFor()`
  `DroitService::hasOneDroit()` -> `DroitService::hasOneDroitFor()`

## [5.0.7] - 2026-07-22

### Corrections

- Encadrement des appels depot-cmis pour ne plus être pollué par les deprecated #2521

## [5.0.6] - 2026-07-06

### Ajouts

- Container `libriciel-stack-update` permettant la mise à jour automatique de l'application #2494

### Évolutions

- Création des services `AnnuaireContactService`, `AnnuaireExportService`, `AnnuaireGroupeService` et
  `AnnuaireImportService` pour les opérations sur l'annuaire #2478
- Suppression du paramètre interne `id_e` dans `AnnuaireGroupeSQL`, `id_e` doit être directement passé à l'appel des
  méthodes #2477

### Corrections

- Correction du libellé 'Mail sécurisé avec réponse (réponse) - déprécié' de `mailsec-bidir-reponse` #2489
- La liste des entités pouvait présenter l'entité racine sans les droits utilisateur #2480
- Prise en compte du "Nombre de jour avant relance du mail sécurisé" suivant la dernière date de renvoi
  pour les relances des mails sécurisés #2484
- Correction des dépréciations PHP 8.4 dans LDAPWrapper #2474
- Il manquait le truncate du titre du dossier si sa taille dépasse 255 bytes lors de l'envoi à iparapheur REST #2486
- Prise en compte du "Nombre de jour avant relance du mail sécurisé" suivant la dernière date de renvoi
  pour les relances des mails sécurisés #2495
- Les uploads envoyés en `Transfer-Encoding: chunked` (ex. Spring WebClient) arrivaient vides #2507

### Dépréciations

- La classe `AnnuaireGroupe` est dépréciée au profit de `AnnuaireGroupeSQL` #2477
- La classe `AnnuaireExporter` est dépréciée au profit de `AnnuaireExportService` #2478
- La classe `AnnuaireImporter` est dépréciée au profit de `AnnuaireImportService` #2478

### Sécurité

- Faille de contrôle d'accès sur la gestion des utilisateurs
  (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N) #2497
- Faille de contrôle d'accès
  (CVSS 7.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:L/I:H/A:N) #2498
- Faille d'injection SQL
  (CVSS 8.8 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H) #2496
- Faille IDOR (CVSS 7.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:L/A:N) #2499
- Faille IDOR (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N) #2500
- Faille de contrôle d'accès sur la gestion des utilisateurs
  (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N) #2501
- Faille de lecture de fichier arbitraire
  (CVSS 7.7 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:C/C:H/I:N/A:N) #2502

## [5.0.5] - 2026-06-01

### Corrections

- Un utilisateur qui n'a pas le droit `utilisateur:lecture` ne pouvait pas ajouter/modifier ses notifications #2466
- Il y avait un message `Syntax error` lors de la vérification du visa `facture-cpp` (régression 4.1.3) #2470
- Assignation des tâches orphelines au lancement de pastell #2457
- Fix : échec de l'envoi d'archive pour les fichiers découpés en de nombreux morceaux (suffixe de découpage porté à 6 caractères) #2464

### Sécurité

- Faille d'exécution de commande shell
  (CVSS 7.2 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:H/I:H/A:H) #2465
- Faille XSS #2468

## [5.0.4] - 2026-05-04

### Ajouts

- Ajout de ls-dossier-marche activable #2455

### Corrections

- Les identifiants de champs ne peuvent plus commencer par un chiffre (erreur Twig lors de la génération de bordereaux
  SEDA) #2161
- Correction de l'extraction des données pour les fichiers PES de type PJ dans le flux pes-marche #2172
- Bloquer la suppression d'une entité si des contacts ou groupes existent dans son annuaire #2432
- Lors de la suppression d'une entité, nettoyer les rôles d'annuaire et notifications associés #2432
- Lors de la suppression d'un utilisateur, nettoyer les notifications, tokens API et demandes de changement d'email
  associés #2434
- Lors de la suppression d'un connecteur, nettoyer les fréquences de connecteur associées #2435
- Lors de la suppression d'un document, nettoyer les notifications en attente d'envoi associées #2436
- Lors de la suppression d'une tâche automatique, nettoyer les workers associés #2438
- Lors de la suppression d'un groupe d'annuaire, nettoyer les appartenances des contacts associés #2439
- Mise à jour du mail dans `notifications_digest` à la modification #2442
- Correction d'un commentaire du connecteur mailsec #2459
- Correction des doublons lors de la récupération des actes S2low #2429
- Gestion des utilisateurs exclusivement API par API #2441 :
    - Ajout de la route `POST /api/v2/utilisateur/:id_u/token/:id_token/renew` pour renouveler un jeton pour un autre
      utilisateur (droit `utilisateur:edition` requis)
    - Ajout de la route `DELETE /api/v2/utilisateur/:id_u/token/:id_token` pour supprimer un jeton pour un autre
      utilisateur (droit `utilisateur:edition` requis)
- Il n'est plus possible de créer ou modifier des gestionnaires de tâches avec 0 processus alloués #2414
- les URLs des mails sécurisés n'affichent plus le port 443 par défaut #2430
-  iParapheur REST : suppression du LogDossier superflu (sans timestamp ni nom) qui apparaissait en dernier
   dans `iparapheur_historique.xml` #2443
- Migration iParapheur SOAP → REST : correspondance d'identifiant de dossier iParapheur REST pour les dossiers créés avec un connecteur SOAP #2444
- Corrections d'erreurs silencieuses à l'envoi d'un dossier en signature iParapheur REST V5 avec un dossier mal configuré #2454

## [5.0.3] - 2026-04-07

### Ajouts

- Gestion des utilisateurs exclusivement API par API #1943 :
    - Ajout du paramètre `is_api` à la création d'un utilisateur : crée un utilisateur sans email, authentifiable par
      jeton uniquement
    - Ajout de la route `POST /api/v2/utilisateur/:id_u/token` pour créer un jeton pour un autre utilisateur (droit
      `utilisateur:edition` requis)

### Corrections

- Il manquait des contrôles pour l'évolution en 4.0.6
  "Seul l'utilisateur peut gérer ses notifications, l'administrateur n'a plus les droits #1886" #2402
- Les boutons `Exporter` et `Traitement par lot` apparaissaient si on changeait de page sans avoir fait de recherche #1425
- En signature PAdES via iParapheur, le fichier signé est désormais enregistré avec le nom et l'extension retournés #2134
- Un mail sécurisé protégé par mot de passe n'est plus marqué comme 'lu' tant que le mot de passe n'a pas été saisi #2410
- Un mail sécurisé n'était pas envoyé lorsque le champ configuré comme titre dans le studio était de type fichier #1880
- Il n'est plus possible de créer une association de connecteur sans préciser le type de dossier #2417
- Le bouton `Retamponner l'acte et les annexes` n'est plus présent après une annulation tdt actes #2264
- Correction de l'arrondi de `Age du premier enregistrement de la table journal` du test du système #2231
- Suppression d'un warning lors d'un dépôt `depot-pastell` si les fichiers annexes ne sont pas présents #2411
- L'envoi d'un mail sécurisé sans connecteur associé échoue désormais avant d'alimenter la liste des envois #1721
- Suppression d'un warning lors de la récupération iParapheur quand le champ annotation est absent de l'historique #2428
- Ajout des champs `Destinataire(s)` et `Copie à` manquants dans les formulaires destinataire de mails sécurisés #2366
- Le rate limit sur les tentatives de connexion n'était pas assez restrictif #2202
- Correction de l'encodage des espaces dans l'URL du connecteur `dépôt WebDAV` #1761
- Il y avait un message `Syntax error` lors de la vérification du visa `facture-cpp` (régression 5.0.0) #2416

## [5.0.2] - 2026-03-02

### Corrections

- Les droits de lecture au lieu d'édition sont désormais requis pour consulter un document par API #2228
- Correction de l'erreur "droits insuffisants" lors de l'accès à un événement versé dans le journal historique #2091
- Correction de l'envoi du Content-Type des fichiers uploadés #2188
- Correction de la perte des headers HTTP lors de l'envoi de fichiers multiples #2187
- Correction du tri des entités dans `RoleUtilisateur::getArbreFille` (tri numérique au lieu de lexicographique) #2029
- Correction d'un warning sur la page d'import d'agents de l'entité racine #2401
- Suppression de la valeur inutile "Collectivite" dans la liste des types de dossiers des notifications #2191
- Suppression des clés `collectivite-properties`,`herited-properties` jamais utilisées et de
  `DocumentTypeHTML::displaySelectWithCollectivite` #2191
- Correction du serveur d'exemple dans le connecteur cloudooo (déprécié en 5.0.0) #1963
- Correction du séparateur CSV dans l'import de l'annuaire mails sécurisés (désormais `,`) #2216
-  Correction de l'updater DeletePdfRelanceToMailsec qui bloquait le démarrage
   dans le cas d'un connecteur pdf-relance associé à un flux sans connecteur mailsec associé #2403

## [5.0.1] - 2026-02-02

**Ce patch corrige des failles de sécurité**

### Ajouts

- Liens vers entité et dossier/connecteur ajoutés sur les listes de tâches automatiques #2246
- Ajout de la commande `app:connector:update-sftp-fingerprint` #2303
- Ajout de la commande `app:connector:migrate-ip-soap-rest` #2342
- Ajout de la variable d'environnement `ARCHIVE_CREATION_TIMEOUT` pour définir le temps maximum
  (1200 secondes par défaut) pour la création d'une archive #2386

### Évolutions

- Ajout des paramètres optionnels `with_preuve` et `id_d` à la commande `app:journal:export-history` #2044
- Le champ `allow_on_entite_racine` permet de définir si un connecteur d'entité peut être créé au niveau de l'entité racine #2378
- Types de dossiers issus du studio : Permettre de supprimer un dossier en état `erreur-envoie-sae` #2158
- Récupération des arriérés pes de s2low : Pour les pes dans l'état 'Information disponible',
  si la date de fin de la période de récupération est comprise dans les 15 derniers jours,
  elle ne sera pas prise en compte au profit de la date J-15 #2399

### Corrections

- Les informations des processus liés aux jobs étaient absentes #2394
- Le fil d'ariane n'est plus bloqué sur une entité désactivée #2285
- Remplacement de `trigger_error('Fatal error', E_USER_ERROR)` incompatible php 8.4 par `throw new Error('Fatal error')` #2392
- iparapheur REST, renommage de l'action `display-subtype` en `display-sous-type` pour être à l'identique que iparapheur SOAP #2395
- iparapheur REST, renommage de l'action `test-connexion` en `test-iparapheur` pour être à l'identique que iparapheur SOAP #2395
- iparapheur REST, renommage de l'externalData `iparapheur_subtype` en `iparapheur_sous_type` et retour d'un tableau sans clé
  pour être à l'identique que iparapheur SOAP #2395
- Corrige une erreur qui survenait lors du passage d'un mauvais identifiant dans certaines pages de gestion
  utilisateurs #2379
- Les pages ne sont plus indexées sur les moteurs de recherche #2369
- Certains fichiers envoyés par API n'étaient pas correctement supprimés dans le répertoire temporaire #2396
- Amélioration de la génération d'une archive en mode ZIP utilisant des expressions xpath #2382
- Ajout de `CURLOPT_TIMEOUT` de 60 secondes pour les appels S2low #2083
- Lors de la réponse à un mail sécurisé, le bouton pour supprimer une pièce jointe ne fonctionnait pas #2226

### Suppressions

- Suppression de la fonction `ConnecteurDefinitionFiles::getAll(bool $global = false)`
  remplacée par `ConnecteurDefinitionFiles::getAllConnecteursEntite(bool $isEntiteRacine = false)`
  et `ConnecteurDefinitionFiles::getAllConnecteursGlobaux()` #2378

### Sécurité

- Faille XSRF #2373
- Faille de création/écrasement de fichier arbitraire
  (CVSS 8.8 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H) #2374
- Faille XSS #2375
- Possibilité de récupérer la liste des entités sans avoir les bonnes permissions #2397

## [5.0.0] - 2025-12-16

### Ajouts

- Ajout des permissions daemon:lecture et daemon:edition permettant aux utilisateurs de voir l'état des dossiers en cours #2192
- Création de la table `configuration` pour stocker les paramètres applicatifs. #2232
- Possibilité de créer des gestionnaires de tâches spécifiques à chaque entité via l'interface de configuration #2233
- Ajout des pages relatives à l'accessibilité #1951
- Nouveau connecteur iparapheur V5 REST (iparapheur >= v5.1.22, v5.2.13) #1237
- Possibilité de modifier la variable système ADMIN_EMAIL via l'interface d'administration avancée #2288
- Ajout du supplément `suppl_actes_tdt_versant_sae` : Type de dossier Actes TdT versant (archivage) `ls-actes-tdt-versant-sae` #2266
- Ajout du supplément `suppl_helios_tdt_versant_sae` : Type de dossier Helios TdT versant (archivage) `ls-helios-tdt-versant-sae` #2266
- Les types d'étapes studio sont affichés sur la page extensions #741
- Ajout de la configuration LIBELLE_PLATEFORME_MAIL pour personnaliser le nom de la plateforme dans les mails envoyés #1637
- Un email est envoyé automatiquement à la création d'un utilisateur pour définir son mot de passe #2363

### Évolutions

- **BREAKING** : Amélioration de la cryptographie des exports de connecteurs. Un connecteur exporté en v5 ne pourra pas
  être importé sur une v4 (message : "Le mot de passe est incorrect"). Un connecteur exporté en v4 peut être importé en v5.
- La possibilité de définir des connecteurs d'entités au niveau de l'entité racine ne dépend plus d'une activation #2206
- WorkerSQL::getAllRunningWorker retourne désormais WorkerObject[] au lieu d'un array brut (#2237)
- Stockage du nombre maximal de processus simultanés du gestionnaire de tâches
  en base de données (au lieu d'une variable d'environnement) #2232
- Généralisation du droit `connecteur:action` permettant d'exécuter des actions sur les connecteurs #2241
- L'onglet `Travaux en attente` du gestionnaire de tâches n'affiche plus les travaux suspendus #522
- Le flux `ls-actes-publication` présente de nouvelles données #2179
- **BREAKING** : Le type de dossier "Reprise arriéré actes (TdT versant)" `actes-preversement-seda`
  alimente maintenant `ls-actes-tdt-versant-sae`, il fait partie du `suppl_actes_tdt_versant_sae` #2015
- La classe `TdtChoiceTypologieActes` est déplacée Pastell\Step\Tdt\Acte\ChoiceAction\TypologieChoiceAction #2283
- La classe `TdtTypologieChangeByApi` est déplacée Pastell\Step\Tdt\Acte\Action\TypologieOnChangeAction #2283
- Il n'est plus possible d'utiliser l'adresse mail dans la page "Mot de passe oublié ?" #2309
- Les droits 'changement-email:' ne sont plus sur le rôle admin par défaut #2320
- Renommage de ChorusProImportUtilService::getMinDateStatutCourant en getOldestDateDepuisLe #2340
- Les utilisateurs avec le droit system:edition peuvent désormais changer manuellement l'état d'un dossier #2354
- La variable d'environnement JOURNAL_MAX_AGE_IN_MONTHS est remplacée par JOURNAL_MAX_AGE_IN_DAYS (à 60 jours par défaut) #2358
- Uniformisation des listes de sélection de type de dossier #2351
- Il est possible de modifier un dossier en état "Erreur lors de la transformation du dossier" #2332

### Corrections

- **BREAKING** : Correction du calcul des empreintes dans les connecteurs SFTP (dépôt et glaneur) : les empreintes
  doivent être mises à jour #1667
- Les entités désactivées n'apparaissent plus dans le fil d'ariane #2285

### Suppressions

- Suppression de la fonction WorkerSQL::getInfo remplacé par WorkerSQL::getWorker #2195
- Suppression de la fonction WorkerSQL::getFirstJobToLaunch remplacé par WorkerSQL::getJobsToLaunchByLock #2237
- Suppression de la fonction WorkerSQL::getJobToLaunch remplacé par WorkerSQL::getJobsToLaunch #2237
- Suppression de la fonction WorkerSQL::getRunningWorkerInfo remplacé par WorkerSQL::getRunningWorker #2237
- Suppression de la fonction WorkerSQL::getJobListWithWorker remplacé par JobQueueSQL::getFilteredJobList #2233
- Suppression de la fonction WorkerSQL::getNbJob remplacé par JobQueueSQL::getNbJob #2239
- Suppression de la fonction SignatureConnecteur::hasTypeSousType #2284
- Suppression du paramètre `$archive` sur `SignatureConnecteur::getSignature()` #2312
- Le connecteur `pdf-relance` est supprimé. Il est intégré au connecteur `mailsec` #2269
- Suppression de la classe /connecteur/cpp/lib/UTF8Encoder.php #2274
- Variable d'environnement PASTELL_SITE_BASE remplacé par APP_HOST
- Variable d'environnement WEBSEC_BASE remplacé par MAILSEC_HOST
- Variable d'environnement TIMEZONE remplacé par TZ
- Variable d'environnement MYSQL_DATABASE remplacé par DATABASE_NAME
- Variable d'environnement MYSQL_HOST remplacé par DATABASE_HOST
- Variable d'environnement MYSQL_USER remplacé par DATABASE_USER
- Variable d'environnement MYSQL_PASSWORD remplacé par DATABASE_PASSWORD
- Variable d'environnement MARIADB_DATADIR remplacé par DATABASE_DATADIR
- Variable d'environnement LOGS_PATH remplacé par APP_LOGS_PATH
- Variable d'environnement OPENSSL_CIPHER_STRING_SECURITY_LEVEL
- Suppression du script `force-delete-entite.php`, remplacé par la commande `app:entite:force-delete-entite` #2290
- Suppression du script `test-yml.php` #2292
- Suppression du script `optimize.php`, remplacé par la `commande app:database:optimize` #2293
- Suppression du script `cron-jour.php`, remplacé par la `commande app:notification:daily-digest` #2293
- Suppression de la commande `app:truncate-journal-historique`, remplacé par `app:journal:delete-history` #2294
- Suppression du script `vider-journal-to-historique.php`, remplacé par la commande `app:journal:purge-to-history` #2294
- Suppression des scripts `journal-historique-to-csv.php` et `export-journal_historique.php`, remplacés par la commande
  `app:journal:export-history` #2294
- Suppression du script `fix-module.php`, remplacé par la commande `app:module:change-type` #2295
- Suppression du script `reindex-documents.php`, remplacé par la commande `app:module:reindex` #2297
- Suppression du script `delete-association-authentification.php`, remplacé par la commande `app:connector:dissociate` #2298
- Suppression du script `general-update.php`
- Suppression du script `redis-flush-all.php`
- Suppression du script `workspace_size_by_entite.php`, remplacé par le connecteur de Stats

### Suppressions d'éléments dépréciés

- Suppression de la table collectivite_fournisseur #2205
- Suppression de la table droit #2276
- Suppression de validca et du code lié à l'authentification par certificat #1983
- Suppression du code lié à libersign et la signature locale #1983
- Suppression dans batch : pastell-job-master.php et pastell-job-worker.php #2211
- Suppression dans installation : test-last-job.php, force-delete-module.php, create-admin.php et create-role-admin.php #2211
- Suppression de UtilisateurControler::notificationToogleDailyDigestAction #2211
- Suppression de ConnecteurDisponible::getList, ConnecteurEntiteSQL::getAllGlobal et ConnecteurEntiteSQL::getAllLocal #2211
- Suppression de FluxEntiteHeritageSQL::getAll, FluxEntiteSQL::getAll et FluxEntiteSQL::isUsed #2211
- Suppression de ActionExecutor::checkIntf, Connecteur::isGlobal, ConnecteurDefinitionFiles::getAllByIdE, DocumentTypeFactory::getDocumentType #2211
- Suppression de la classe /pastell-core/DocumentTypeValidation.php (Use Pastell\Configuration\DocumentTypeValidation instead) #2211
- Suppression de TransformationViewer, Use JsonViewer instead #2211
- Suppression des classes HeliosIparapheurSousType et FactureCPPIparapheurSousType, Use IparapheurSousType instead #2211
- Suppression de HeliosGeneriqueXMLFile, TdTExtractionHelios #2211
- Suppression de IParapheur::getMetaDonnee et SignatureRecuperation::getMetaDonnee #2211
- Suppression de FluxDataStandard, use FluxDataSedaDefault instead #2211
- Suppression de SignatureConnecteur::getDossierID #2289
- Suppression de ActionCreator et ActionCreatorSQL use ActionChange instead #2336
- Suppression de ActionChange::updateModification, use addOrUpdateAction instead #2336
- Suppression d'éléments dépréciés de util.php
  (rrmdir, get_argv, exceptionToJson, throwIfFalse, throwLastError, wl_basename, tick, utf8_decode_array) #2347
- Suppression de BaseAPIControllerFactory #2351
- Suppression de BaseAPIController::hasOneDroit, FluxAPIController::listFlux, PastellController::getAPIController,
  Gabarit::getAPIController, ActionExecutor::apiGet, ActionExecutor::apiCall, DocumentTypeFactory::isSuperTypePresent,
  PastellTestCase::getAPIController #2351
- Suppression du connecteur Opensign 'Liberhorodatage', utilisation de 'Horodateur Pastell interne' #2372

### Dépréciations

- TdtTeletransmettre, use Pastell\Step\Tdt\Acte\Action\TdtTeletransmettreAction instead #2278
- TdtRetourTeletransmettre, use Pastell\Step\Tdt\Acte\Action\TdtTeletransmettreRetourAction instead #2278
- Classification, use Pastell\Step\Tdt\Acte\ChoiceAction\ClassificationChoiceAction instead #2278
- IparapheurSousType, use Pastell\Step\Signature\ChoiceAction\ParapheurSousTypeChoiceAction instead #2278
- Connecteur convertisseur-office-pdf Cloudooo #2322
- Le statut cible "SERVICE_FAIT;MANDATEE" sera supprimé pour le type de dossier `facture-cpp` Facture Chorus Pro #1856
- Type de dossier `facture-formulaire-pivot` Facture Formulaire PIVOT #1856
- Connecteur `parametrage-flux-facture-pivot` ParametrageTypeDossierFormulairePivot #1856
- Les Types d'intégration 'Formulaire PIVOT', 'Glaneur PIVOT' et 'Importation Chorus Pro par CSV'
  du type de dossier `facture-cpp` Facture Chorus Pro sont dépréciés, ainsi que les classes associées.
  Seules les factures importées de Chorus Pro seront traitées. #1856
- Connecteur iparapheur soap #2268
- Connecteur `chorus-par-csv` ChorusPro par CSV #2356
## [4.1.27] - 2027-01-04

### Ajouts

- Commande `app:user:invalidate-password` pour invalider le mot de passe, les sessions (et optionnellement les jetons
  API) d'un utilisateur, des utilisateurs d'une entité (et de ses entités filles) ou de tous les utilisateurs #2659

### Évolutions

- Configuration de la page de connexion : une configuration qui n'est pas un JSON valide est refusée #2653
- Logique métier de `UtilisateurControler` déplacée dans des services #2655
- Logique métier du `RecipientController` du mail sécurisé déplacée dans des services #2656
- Envoi de fichier par morceaux : la gestion des morceaux est centralisée dans `ChunkUploader::receiveChunk()` #2656
- Logique métier de `EntiteControler` et `EntiteAPIController` déplacée dans des services #2660
- Import de collectivités, suppression d'entité et import/export de configuration : les erreurs (fichier
  incorrect, mot de passe invalide ou expiré, entité non supprimable) sont affichées avec leur cause au lieu d'une
  page d'erreur ou d'un message générique #2660
- Logique métier de `DocumentAPIController` déplacée dans des services #2648
- Logique métier de `UtilisateurAPIController` déplacée dans des services #2664
- `MailsecManager` découpé dans les services `MailsecAccessService`, `MailsecReceiptService` et
  `MailsecResponseService` #2661
- Envoi de fichier par morceaux : l'interface web, le mail sécurisé et l'API passent par le même service
  `DonneesFormulaireChunkUploadService` ; depuis l'interface web et l'API, l'ajout est journalisé, et les actions
  onchange d'un connecteur sont aussi exécutées depuis l'API #2662
- API : l'ajout d'un fichier sur un dossier, et l'envoi d'un fichier par morceaux sur un connecteur, renvoient les
  erreurs des actions onchange dans `onchange_error_list` #2662
- Logique métier de `RoleControler` déplacée dans `RoleService` #2665
- Logique métier de `UtilisateurRoleAPIController` déplacée dans `RoleDelegationService` : l'interface web et l'API
  appliquent les mêmes contrôles à l'ajout et au retrait d'un rôle (utilisateur et rôle existants, rôle délégable)
  #2668
- Logique métier de `ConnecteurControler` déplacée dans des services #2666
- Logique métier de `ConnecteurAPIController` déplacée dans des services : l'interface web et l'API appliquent les
  mêmes contrôles à l'exécution d'une action, à la création d'un connecteur, à la modification de son libellé et à la
  consultation de ses données externes #2670
- Interface web : le libellé est obligatoire à la création d'un connecteur, comme dans l'API #2670
- Logique métier de `MailSecControler` (carnet d'adresses) déplacée dans les services `AnnuaireContactService`,
  `AnnuaireGroupeService`, `AnnuaireRoleService` et `AnnuaireSuggestionService` #2671
- Logique métier de `FluxControler` déplacée dans des services #2669
- Logique métier de `AideControler` déplacée dans `HelpContentService` #2672

### Corrections

- Connexion externe : le message d'erreur d'un login inconnu inversait le login et le système d'authentification #2658
- API : la modification d'un utilisateur de type API échouait faute d'adresse email #2664
- API : la modification d'un utilisateur identifié par son seul login (`PATCH /utilisateur`) échouait #2667
- Interface web : la création d'un jeton vérifie désormais le nom et la date d'expiration, comme l'API #2664
- API : un morceau de fichier invalide envoyé sur `/chunk` renvoie une erreur 400 au lieu d'un succès #2656
- Envoi de fichier par morceaux : l'envoi sur un champ qui n'est pas un champ fichier est refusé #2656
- Détail d'une entité : le centre de gestion n'était jamais affiché sous forme de lien #2660
- Import CSV : la liste des centres de gestion était vide à l'ouverture de l'onglet par défaut, et l'import des grades
  ne revenait pas sur l'onglet « grades » #2660
- API : à la création ou à la modification d'une entité, un paramètre `entite_mere` ou `centre_de_gestion` qui n'est
  pas un identifiant d'entité est refusé avec un message explicite au lieu d'une erreur interne #2660
- Passage d'un dossier en erreur fatale (`fatal-error`) : ses travaux programmés ne sont plus supprimés lorsque
  l'action échoue, et le sont désormais aussi via l'API #2648
- API : un fichier dont le nom est vide ou vaut « 0 » peut désormais être téléchargé #2648
- Récupération des réponses de la préfecture (S2low) : un échec de téléchargement ne crée plus de dossier vide #2663
- Récupération des réponses de la préfecture (S2low) : une réponse sans identifiant unique d'acte ne crée plus de
  dossier vide et ne bloque plus les suivantes #2663
- Tâches automatiques : l'arrêt d'un worker sur une erreur PHP est désormais journalisé #2663
- API : l'ajout d'un fichier renvoie désormais une erreur lorsque le fichier n'a pas pu être ajouté (par exemple si
  une action est déjà en cours sur le dossier) #2648
- API : la modification d'une donnée externe transmettait un nom de champ erroné à l'action de choix #2648
- API : un identifiant d'entité, un numéro de fichier ou un paramètre de dossier mal typé est refusé avec une erreur 400
  ou 404 au lieu d'une erreur interne #2670
- API : l'envoi d'un fichier par morceaux sur un connecteur enregistrait l'identifiant de l'utilisateur à la place de
  celui de l'entité dans l'historique du connecteur #2662
- Envoi de fichier par morceaux depuis l'interface web : une erreur est renvoyée lorsque le fichier n'a pas pu être
  ajouté (par exemple si une action est déjà en cours sur le dossier) #2662
- Envoi de fichier par morceaux depuis l'interface web et le mail sécurisé : un nom de fichier vide, `.` ou `..` est
  refusé, comme dans l'API #2662
- API : l'ajout d'un fichier sur un champ qui n'est pas un champ fichier est refusé ; un champ absent de la définition
  reste accepté #2662
- Interface web : l'ajout ou le retrait d'un rôle pour un utilisateur ou un rôle inexistant affiche un message
  d'erreur au lieu d'être effectué ou d'afficher un message incomplet #2668
- API : le rôle « aucun droit » peut être retiré d'un utilisateur, comme dans l'interface web #2668
- Interface web : l'ajout d'un rôle ne propose que les entités sur lesquelles on peut modifier les utilisateurs #2668
- Connecteur : le téléchargement d'un fichier absent affiche une erreur au lieu d'un fichier vide #2666
- API : les actions d'un connecteur global qui n'a pas de définition pour les entités (par exemple l'horodateur
  interne) peuvent être exécutées au lieu de renvoyer « Impossible de trouver le connecteur » #2670
- API : un fichier de connecteur dont le nom vaut « 0 » peut désormais être téléchargé #2670
- API : la consultation des données externes d'un connecteur exige le droit d'édition sur les connecteurs, comme dans
  l'interface web #2670
- API : le libellé d'un connecteur peut valoir « 0 », comme dans l'interface web #2670
- API : l'envoi par morceaux d'un fichier de connecteur sans nom de champ est refusé #2670
- API : une valeur non numérique du paramètre `global` à la création d'un connecteur renvoie une erreur 400 au lieu
  d'une erreur interne #2670
- API : un identifiant, un numéro de fichier ou un paramètre de connecteur mal typé est refusé avec une erreur 400 ou
  404 au lieu d'une erreur interne #2670
- Carnet d'adresses : l'affichage d'un groupe ou d'un contact inexistant affiche un message d'erreur au lieu d'une page
  incomplète #2671
- Carnet d'adresses : retirer des contacts d'un groupe sans en sélectionner affiche un message d'erreur au lieu d'une
  confirmation #2671
- Journal des modifications d'une extension : les balises de titre du HTML généré étaient mal fermées #2672

### Dépréciations

- Méthodes de `PastellControler` dépréciées #2653 :
  - `getEntiteSQL()` au profit de `EntityInfoService`, `EntityHierarchyService` et `EntityUpdateService`
  - `getConnecteurEntiteSQL()` au profit de `ConnecteurInfoService`
  - `getWorkerSQL()` au profit de `JobConsultationService` et `WorkerManagementService`
  - `getUtilisateur()` au profit de `UserInfoService`, `UserUpdateService`, `UserCertificateService` et
    `UtilisateurListService`
  - `getDocumentSQL()` au profit de `DocumentInfoService`
  - `getRoleSQL()` au profit de `RoleService`
  - `getFluxEntiteSQL()` au profit de `FluxConnecteurListService` et `ConnecteurInfoService`
- Méthode `getSQLQuery()` de `PastellControler` dépréciée au profit de `getInstance()` sur la classe SQL voulue #2653
- Méthode `getExtensionSQL()` de `PastellControler` dépréciée au profit de `Extensions` #2653
- Méthode `getLoginPageConfiguration()` de `PastellControler` dépréciée au profit du service
  `LoginPageConfigurationService` #2653
- Classe `AdminControler` et ses méthodes `createAdmin()`, `fixDroit()` et `createOrUpdateAdmin()` dépréciées au
  profit du service `AdminUserService` #2657
- Méthode `downloadAll()` de `DonneesFormulaireControler` dépréciée au profit du service
  `DonneesFormulaireFileService` #2652
- Méthodes `apiExternalConnexion()` et `connexionActionRedirect()` de `ConnexionControler` dépréciées au profit des
  services `ExternalAuthenticationService` et `UserLoginService` #2658
- Méthode `isFieldExposed()` de `MailsecManager` dépréciée au profit du service `MailsecFileService` #2656
- Méthode `checkRecipientAccess()` de `MailsecManager` dépréciée au profit de
  `MailsecAccessService::peekMailsecInfo()` #2656
- Classe `MailsecManager` dépréciée #2661 :
  - `getMailsecInfo()`, `peekMailsecInfo()` et `verifyPassword()` au profit de `MailsecAccessService`
  - `generateReceipt()` et `updateReceipt()` au profit de `MailsecReceiptService`
  - `checkResponseCanBeEdited()`, `createDocumentResponse()` et `validateResponse()` au profit de
    `MailsecResponseService`
- Méthodes `setRequest()`, `getUploadChunkDirectory()`, `getConfig()`, `getRequest()` et `uploadChunk()` de
  `ChunkUploader` dépréciées au profit de `ChunkUploader::receiveChunk()` #2656
- Méthodes `detailEntite()` et `listEntite()` de `EntiteControler` dépréciées au profit de `detailAction()` #2660
- Méthode `hasManyCollectivite()` de `EntiteControler` dépréciée au profit de
  `UtilisateurEntiteService::hasSeveralEntities()` #2660
- Méthodes `getAll()`, `externalDataAction()`, `patchExternalData()`, `getFichier()`, `postFile()`,
  `receiveFileAction()`, `actionAction()` et `postChunk()` de `DocumentAPIController` dépréciées au profit de `get()`,
  `post()` et `patch()` #2648
- Méthodes `addSeveralAction()` et `deleteSeveralAction()` de `UtilisateurRoleAPIController` dépréciées au profit
  de `compatV1Edition()` #2668
- Méthode `getConnecteurDefinitionFile()` de `ConnecteurControler` dépréciée au profit du service
  `ConnecteurDefinitionService` #2666
- Méthodes `listAllConnecteur()`, `detail()`, `getExternalData()`, `patchExternalData()`, `readFichier()`,
  `patchContent()`, `postFile()`, `postAction()` et `postChunk()` de `ConnecteurAPIController` dépréciées au profit de
  `get()`, `post()` et `patch()` #2670
- Méthode `getFichier()` de `ConnecteurAPIController` dépréciée au profit du service `ConnecteurFileService` et
  méthode `checkedConnecteur()` au profit de `ConnecteurInfoService::getInfoForEntity()` #2670
- Méthode `deleteAllGroupFromContact()` de `AnnuaireGroupeSQL` dépréciée au profit de `deleteFromAllGroupes()` #2671
- Méthode `hasInheritanceAllFlux()` de `FluxEntiteHeritageSQL` dépréciée au profit du service `FluxInheritanceService`
  #2669

### Sécurité

- Faille de contrôle d'accès sur le déverrouillage de l'ensemble des travaux du démon
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2653
- Faille de contrôle d'accès sur l'ajout de fichier à la réponse d'un mail sécurisé
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2656
- Faille de contrôle d'accès sur la liste des entités
  (CVSS 3.1 - criticité FAIBLE - CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:U/C:L/I:N/A:N) #2660
- Divulgation d'information dans le détail d'un dossier via l'API
  (CVSS 4.2 - criticité MOYENNE - CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:U/C:L/I:L/A:N) #2648
- Renforcement des contrôles sur la modification d'un dossier via l'API
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2648
- Faille de contrôle d'accès sur l'envoi de fichier par morceaux depuis l'interface web : champ non modifiable ou
  dossier qui ne peut plus être modifié
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2662
- Faille de contrôle d'accès sur l'ajout et le retrait des rôles d'un utilisateur depuis l'interface web
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2668
- Faille de contrôle d'accès sur la création d'un connecteur global ou d'un connecteur de l'entité racine depuis
  l'interface web
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2666
- Faille de contrôle d'accès sur le téléchargement d'un fichier de connecteur via l'API : le droit d'édition sur les
  connecteurs est désormais exigé, comme dans l'interface web
  (CVSS 6.5 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N) #2670
- Faille de contrôle d'accès sur la gestion du carnet d'adresses depuis l'interface web
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2671
- Divulgation d'information dans le carnet d'adresses depuis l'interface web
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:L/I:N/A:N) #2671
- Faille XSS sur les formulaires réaffichés après une erreur : carnet d'adresses, entité et changement d'email
  (CVSS 3.7 - criticité FAIBLE - CVSS:3.1/AV:N/AC:H/PR:L/UI:R/S:U/C:L/I:L/A:N) #2671
- Faille XSS sur les pages d'association des connecteurs
  (CVSS 5.4 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:N/UI:R/S:U/C:L/I:L/A:N) #2669
- Faille SSRF
  (CVSS 7.2 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:H/I:H/A:H) #2678
- Faille XSRF
  (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:N/UI:R/S:U/C:N/I:H/A:H) #2676
- Faille de traversée de répertoire
  (CVSS 7.2 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:H/I:H/A:H) #2677

## [4.1.26] - 2026-12-07

### Corrections

- Envoi d'un acte à S²low : les caractères typographiques de l'objet ne sont plus remplacés par « ? » #2630
- L'API de consultation des rôles d'un utilisateur renvoyait dans le champ `droits` l'ensemble des droits de
  l'utilisateur au lieu des seuls droits du rôle #2635
- Télétransmission par lot : seul le premier dossier passait dans l'état « Tentative de télétransmission sur le TDT »
  #2647

### Dépréciations

- Paramètre `file_name` contenant un chemin dans les API d'envoi de fichier des dossiers et des connecteurs : seul
  le nom de base est conservé ; un tel paramètre sera refusé en 6.0 #2650
- Classe `DocumentEmail` dépréciée au profit de `DocumentEmailSQL` et des services `DocumentEmailService` et
  `DocumentEmailReadService` #2610
- Classe `DocumentActionEntite` dépréciée au profit de `DocumentActionEntiteSQL` et des services `DocumentEntiteService`
  et `DocumentSearchService` #2618
- Classe `UsersToken` dépréciée au profit de `UserTokenService` #2621
- Classe `ConnecteurDisponible` dépréciée au profit du service `ConnecteurAvailabilityService` #2622
- Classe `TableCheck` dépréciée au profit de `SQLQuery::getTablesMarkedAsCrashed()` #2623
- Classe `UtilisateurRoleCache` dépréciée au profit de `UtilisateurRoleCacheService` #2624
- Classe `ConnecteurFrequence` et méthodes associées de `ConnecteurFrequenceSQL`, `JobManager` et `DaemonControler`
  dépréciées au profit de `ConnecteurFrequenceData` et du service `ConnecteurFrequenceService` #2625
- Méthodes `removeEntite()`, `getEntiteFromData()`, `getDenomination()`, `getCDG()`, `getSiren()`,
  `getExtendedInfo()`, `getFilleInfoNavigation()`, `getAncetreNav()`, `getAncetreId()`, `getAllChildren()`,
  `getTreeEntity()`, `updateAncestor()` et `updateAllAncestors()` de `EntiteSQL` dépréciées au profit des services `EntityInfoService`,
  `EntityHierarchyService` et `EntiteDeletionService` #2627
- Service `EntityUtilitiesService` déprécié au profit de `RootEntity::addDenomination()` #2627
- Constantes `TYPE_COLLECTIVITE`, `TYPE_CENTRE_DE_GESTION`, `ENTITE_RACINE_DENOMINATION` et `ID_E_ENTITE_RACINE` de
  `EntiteSQL` dépréciées au profit de l'enum `EntityType` et de la classe `RootEntity` #2627
- Méthodes `getAllType()`, `getNom()`, `isActive()` et `isCDG()` de `EntiteSQL` dépréciées au profit de l'enum
  `EntityType` et du service `EntityInfoService` #2627
- Méthodes `getAllWithSameType()`, `getConnecteurId()`, `setInheritance()`, `setInheritanceAllFlux()` et
  `toogleInheritance()` de `FluxEntiteHeritageSQL` dépréciées au profit du service `FluxInheritanceService` #2628
- Méthode `getConnectorForFlux()` de `FluxControler` dépréciée au profit du service `FluxConnecteurListService` #2628
- Classe `ActionCreatorSQL` dépréciée au profit de `ActionChange` #2629
- Méthode `getActionCreator()` de `ActionExecutor` dépréciée au profit de `getActionChange()` #2629
- Méthodes `getJobToLaunch()` et `getFirstJobToLaunch()` de `WorkerSQL` dépréciées au profit du service
  `JobLaunchService` #2633
- Méthodes `getChaineHerited()` et `getFromNomDenomination()` de `AnnuaireRoleSQL` et `AnnuaireGroupeSQL` dépréciées
  au profit des services `AnnuaireRoleService` et `AnnuaireGroupeService` #2634
- Méthodes `setPassword()`, `verifPassword()`, `create()`, `setCertificat()` et `getUserFromData()` de `UtilisateurSQL`
  dépréciées au profit des services `UserPasswordService`, `UserCreationService`, `UserCertificateService` et
  `UserInfoService` #2632
- Méthode `validMail()` de `UtilisateurSQL` dépréciée car inutilisée #2632
- Méthodes `edit()`, `getDroit()`, `updateDroit()`, `addDroit()`, `getAuthorizedRoleToDelegate()` et
  `getRoleLibelle()` de `RoleSQL` dépréciées au profit des services `RoleService` et `RoleDelegationService` #2635
- Méthodes `add()` et `confirm()` de `UtilisateurNewEmailSQL` dépréciées au profit du service
  `UserEmailChangeService` #2636
- Méthode `getUtilisateurNewEmailSQL()` de `UtilisateurControler` dépréciée au profit du service
  `UserEmailChangeService`, et méthode `getNotificationMail()` dépréciée car inutilisée #2636
- Méthode `getNewId()` et constante `MAX_ESSAI` de `DocumentSQL` dépréciées au profit du service `DocumentIdService`
  #2642
- Méthodes `getIdFromTitre()` et `getIdFromEntiteAndTitre()` de `DocumentSQL` dépréciées car inutilisées #2642
- Méthode `createJob()` de `JobQueueSQL` dépréciée au profit du service `JobCreationService`, et méthode
  `getJobLock()` dépréciée car inutilisée #2643
- Méthode `getUsedByConnecteurIfUnique()` de `FluxEntiteSQL` dépréciée au profit du service
  `ConnecteurAssociationService` #2644
- Méthode `edit()` de `ConnecteurEntiteSQL` dépréciée au profit du service `ConnecteurModificationService` #2645
- Méthodes `getDisponibleUsed()`, `getDisponibleUsedLocal()`, `getOne()`, `getAllId()` et `listNotUsed()` de
  `ConnecteurEntiteSQL` dépréciées car inutilisées #2645
- Méthode `add()` de `AgentSQL` dépréciée au profit du service `AgentImportService` #2646
- Méthode `reindex()` de `DocumentControler` dépréciée au profit du service `DocumentReindexService`, et méthodes
  `fixModuleChamps()` et `bulkModification()` dépréciées car inutilisées #2647
- Méthode `chunkUploadAction()` de `DocumentControler` dépréciée au profit de
  `DonneesFormulaireControler::chunkUploadAction()` #2647

### Sécurité

- Faille de contrôle d'accès sur la consultation et le téléchargement des certificats utilisateur
  (CVSS 3.1 - criticité BASSE - CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:U/C:L/I:N/A:N) #2617
- Renforcement du contrôle d'accès sur la page de confirmation d'une action sur un dossier
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:L/I:N/A:N) #2647
- Renforcement des contrôles au retour d'une télétransmission par lot
  (CVSS 4.3 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:L/A:N) #2647
- Failles de traversée de chemin
  (CVSS 7.2 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:H/I:H/A:H) #2649
- Faille de traversée de chemin
  (CVSS 8.5 - criticité HAUTE - CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:C/C:H/I:H/A:H) #2650

## [4.1.25] - 2026-11-02

### Corrections

- Les notifications sont supprimées au retrait d'un rôle ou à la modification de ses droits lorsque l'utilisateur n'a
  plus les droits nécessaires #2575

### Dépréciations

- Classe `Journal` et méthodes `getJournal()` dépréciées au profit de `JournalSQL`, `JournalConsultationService`,
  `JournalExportService`, `JournalEntryService` et `JournalEventType` #2595
- Classes `EntiteListe` et `UtilisateurListe` dépréciées au profit de `EntiteSQL`, `UtilisateurSQL` et du service
  `UtilisateurListService` #2601
- Classe `DocumentEntite` dépréciée au profit de `DocumentEntiteSQL` et des services `DocumentRoleService` et
  `DocumentEntiteService` #2611

### Sécurité

- Faille de contrôle d'accès sur la création de connecteur
  (CVSS 7.2 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:H/I:H/A:H) #2612

## [4.1.24] - 2026-10-22

### Dépréciations

- Classe `Notification` dépréciée au profit de `NotificationSQL` et des services `NotificationService` et
  `NotificationSubscription` #2582
- Classe `RoleUtilisateur` dépréciée au profit de `UtilisateurRoleSQL` et des services `UtilisateurRoleService`,
  `UtilisateurEntiteService` et `RoleDelegationService` #2594
- `DroitService::getAllDroitEntite()` et `DroitService::getAllDroit()` dépréciées au profit de
  `getUnrestrictedDroitsForEntite()` et `getUnrestrictedDroits()` #2596

### Sécurité

- [CVE-2026-109618](https://github.com/php/php-src/security/advisories/GHSA-w8hw-w9fx-j79w) (criticité CRITIQUE)
  RCE via OOM corruption #2608
- [CVE-2026-109619](https://github.com/php/php-src/security/advisories/GHSA-6wmf-4rv5-p3rp) (criticité CRITIQUE)
  RCE via stale global state #2608

## [4.1.23] - 2026-10-05

### Évolutions

- Accès à la base et logique métier sortis des gabarits vers les contrôleurs ; les vues n'exposent plus `sqlQuery`,
  `objectInstancier` ni `roleUtilisateur` #2569
- Logique de réinitialisation de mot de passe extraite de `ConnexionControler` vers un `PasswordResetService` dédié #2580
- Nouvelle commande `app:workspace:orphan-check` : liste et supprime les fichiers de documents/connecteurs du workspace sans référence en base #2585
- Activation/désactivation d'un utilisateur déléguée à `UserUpdateService` #2581
- Chorus Pro - Cadre réforme septembre 2026 : Le statut « à recycler » n'est plus permis 
  (s'il est renseigné malgré tout, il sera traduit en « rejetée » par Chorus Pro) #2467
- Passage de phpseclib v2 à phpseclib v3

### Corrections

- Ajout/suppression d'une annexe TdT : les typologies déjà choisies sont conservées #1184
- Harmonisation des pages de confirmation de suppressions #2560
- Mail sécurisé : le passage en non reçu n'est plus repoussé par les renvois (régression 4.1.20) #2571
- Expressions Twig : la lecture des attributs d'un noeud XML (`node.attributes.V`) est de nouveau autorisée
  (régression 4.1.22) #2572
- Upload multiple : les fichiers ne sont plus perdus lors d'un ajout en lot #2584
- Mail sécurisé : l'envoi d'un fichier par le destinataire ne régénère plus l'accusé de notification à chaque morceau
  envoyé #2586
- Le bandeau d'avertissement de faille de sécurité n'est visible que pour les utilisateurs ayant le droit
  `system:lecture` sur l'entité racine #2589

### Sécurité

- Faille de contrôle d'accès sur le traitement par lot
  (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:H/A:H) #2587
- Faille de contrôle d'accès sur la modification de dossier par l'API
  (CVSS 6.1 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:H/A:L) #2588
- Faille de contrôle d'accès sur le studio
  (CVSS 6.5 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:H/A:L) #2591
- Faille IDOR sur les actions d'un dossier
  (CVSS 7.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:U/C:H/I:H/A:L) #2590
- Faille de traversée de chemin sur le glaneur
  (CVSS 7.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:H/PR:L/UI:N/S:U/C:H/I:L/A:H) #2592

## [4.1.22] - 2026-09-07

### Ajouts

- Commande `app:database:foreign-key-check` : détecte et nettoie les clés étrangères orphelines dans la base de
  données #2540

### Corrections

- Message d'erreur explicite en cas de zip malformé lors de la génération d'un bordereau SEDA #2539
- Mise à jour du lien "Tester les expressions XPath" dans la documentation des expressions Twig #2532
- Édition des droits d'un rôle : les droits inconnus ne bloquent plus la mise à jour #2532
- Le type de dossier sélectionné était perdu en changeant d'entité depuis `Document/index` #2543
- À chaque exécution de l'action import-facture, le fichier yml de l'instance du connecteur CPP était modifié #2544
- Un connecteur CPP non configuré n'est plus masqué de la liste des associations de connecteurs globaux #2558

### Sécurité

- Faille IDOR (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N) #2551
- Faille XSS (CVSS 7.3 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:R/S:U/C:H/I:H/A:N) #2550
- Faille de contrôle d'accès sur la gestion des utilisateurs
  (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N) #2549
- Absence de limitation des tentatives de connexion sur l'authentification LDAP
  (CVSS 6.5 - criticité MOYENNE - CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:L/I:N/A:L) #2552
- Faille d'exécution de code (CVSS 8.8 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H) #2556
- Faille IDOR sur le mail sécurisé (CVSS 7.5 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N) #2553
- Faille de contrôle d'accès sur la suppression des jetons des utilisateurs web
  (CVSS 3.8 - criticité FAIBLE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:N/I:L/A:L) #2559

## [4.1.21] - 2026-08-03

### Évolutions

- Centralisation des vérifications de droits dans `DroitService` : ajout de l'énumération `DroitType` et des
  méthodes `DroitService::getDroitFor()` et `DroitService::hasDroitFor()` #2491

### Corrections

- Consultation de la réponse d'un mail sécurisé via l'API : droits de lecture vérifiés sur le type de dossier d'origine
  et non plus sur celui de la réponse (ex. `mailsec-bidir:lecture` au lieu de `mailsec-bidir-reponse:lecture`) #2488
- Il manquait le numéro de l'acte pour la recherche avancée de ls-actes #2479

### Dépréciations

- Les méthodes de construction de chaîne de droit sont dépréciées au profit de `DroitService::getDroitFor()` :
  `DroitService::getDroitLecture()`, `DroitService::getDroitEdition()`, `DroitService::getActionPermission()`,
  `RoleUtilisateur::getDroit()`, `RoleUtilisateur::getDroitLecture()`, `RoleUtilisateur::getDroitEdition()` #2491
- Les méthodes de vérification de droit `DroitService::hasDroit()`, `DroitService::hasDroitConnecteurLecture()`,
  `DroitService::hasDroitConnecteurEdition()`, `DroitService::hasConnectorActionPermission()` et
  `DroitService::hasDroitUtilisateurLecture()` sont dépréciées au profit de `DroitService::hasDroitFor()` #2491
- Les méthodes `PastellControler::verifDroit()` et `PastellControler::hasDroit()` sont dépréciées au profit de
  `PastellControler::checkDroitFor()` et `PastellControler::hasDroitFor()` #2510
- Les méthodes intermédiaires de vérification de droit des contrôleurs `PastellControler::hasDroitEdition()`,
  `PastellControler::hasEntiteDroitLecture()`, `PastellControler::hasUtilisateurDroitLecture()`,
  `PastellControler::hasConnecteurDroitLecture()`, `PastellControler::hasConnecteurDroitEdition()` et
  `PastellControler::hasConnectorActionPermission()` sont dépréciées au profit de
  `PastellControler::checkDroitFor()` #2515
- Dépréciation des méthodes de vérification de droit de l'API au profit de leur équivalent `…For()` #2518 :
  `BaseAPIController::checkDroit()` -> `BaseAPIController::checkDroitFor()`
  `BaseAPIController::checkOneDroit()` -> `BaseAPIController::checkOneDroitFor()`
  `BaseAPIController::hasOneDroit()` -> `BaseAPIController::hasOneDroitFor()`
  `DroitService::hasOneDroit()` -> `DroitService::hasOneDroitFor()`

## [4.1.20] - 2026-07-06

### Ajouts

- Container `libriciel-stack-update` permettant la mise à jour automatique de l'application #2494

### Évolutions

- Création des services `AnnuaireContactService`, `AnnuaireExportService`, `AnnuaireGroupeService` et
  `AnnuaireImportService` pour les opérations sur l'annuaire #2478
- Suppression du paramètre interne `id_e` dans `AnnuaireGroupeSQL`, `id_e` doit être directement passé à l'appel des
  méthodes #2477

### Corrections

- Correction du libellé 'Mail sécurisé avec réponse (réponse) - déprécié' de `mailsec-bidir-reponse` #2489
- La liste des entités pouvait présenter l'entité racine sans les droits utilisateur #2480
- Prise en compte du "Nombre de jour avant relance du mail sécurisé" suivant la dernière date de renvoi
  pour les relances des mails sécurisés #2484

### Dépréciations

- La classe `AnnuaireGroupe` est dépréciée au profit de `AnnuaireGroupeSQL` #2477
- La classe `AnnuaireExporter` est dépréciée au profit de `AnnuaireExportService` #2478
- La classe `AnnuaireImporter` est dépréciée au profit de `AnnuaireImportService` #2478

### Sécurité

- Faille de contrôle d'accès sur la gestion des utilisateurs
  (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N) #2497
- Faille de contrôle d'accès
  (CVSS 7.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:L/I:H/A:N) #2498
- Faille d'injection SQL
  (CVSS 8.8 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H) #2496
- Faille IDOR (CVSS 7.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:L/A:N) #2499
- Faille IDOR (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N) #2500
- Faille de contrôle d'accès sur la gestion des utilisateurs
  (CVSS 8.1 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:N) #2501

## [4.1.19] - 2026-06-01

### Corrections

- Un utilisateur qui n'a pas le droit `utilisateur:lecture` ne pouvait pas ajouter/modifier ses notifications #2466
- Il y avait un message `Syntax error` lors de la vérification du visa `facture-cpp` (régression 4.1.3) #2470

### Sécurité

- Faille d'exécution de commande shell
  (CVSS 7.2 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:H/I:H/A:H) #2465
- Faille XSS #2468

## [4.1.18] - 2026-05-04

### Ajouts

- Ajout de ls-dossier-marche activable #2455

### Corrections

- Les identifiants de champs ne peuvent plus commencer par un chiffre (erreur Twig lors de la génération de bordereaux
  SEDA) #2161
- Correction de l'extraction des données pour les fichiers PES de type PJ dans le flux pes-marche #2172
- Bloquer la suppression d'une entité si des contacts ou groupes existent dans son annuaire #2432
- Lors de la suppression d'une entité, nettoyer les rôles d'annuaire et notifications associés #2432
- Lors de la suppression d'un utilisateur, nettoyer les notifications, tokens API et demandes de changement d'email
  associés #2434
- Lors de la suppression d'un connecteur, nettoyer les fréquences de connecteur associées #2435
- Lors de la suppression d'un document, nettoyer les notifications en attente d'envoi associées #2436
- Lors de la suppression d'une tâche automatique, nettoyer les workers associés #2438
- Lors de la suppression d'un groupe d'annuaire, nettoyer les appartenances des contacts associés #2439
- Mise à jour du mail dans `notifications_digest` à la modification #2442
- Correction d'un commentaire du connecteur mailsec #2459
- Correction des doublons lors de la récupération des actes S2low #2429
- Gestion des utilisateurs exclusivement API par API #2441 :
  - Ajout de la route `POST /api/v2/utilisateur/:id_u/token/:id_token/renew` pour renouveler un jeton pour un autre
    utilisateur (droit `utilisateur:edition` requis)
  - Ajout de la route `DELETE /api/v2/utilisateur/:id_u/token/:id_token` pour supprimer un jeton pour un autre
    utilisateur (droit `utilisateur:edition` requis)

## [4.1.17] - 2026-04-07

### Ajouts

- Gestion des utilisateurs exclusivement API par API #2418 :
  - Ajout du paramètre `is_api` à la création d'un utilisateur : crée un utilisateur sans email, authentifiable par
    jeton uniquement
  - Ajout de la route `POST /api/v2/utilisateur/:id_u/token` pour créer un jeton pour un autre utilisateur (droit
    `utilisateur:edition` requis)

### Corrections

- Il manquait des contrôles pour l'évolution en 4.0.6
  "Seul l'utilisateur peut gérer ses notifications, l'administrateur n'a plus les droits #1886" #2402
- Les boutons `Exporter` et `Traitement par lot` apparaissaient si on changeait de page sans avoir fait de recherche #1425
- En signature PAdES via iParapheur, le fichier signé est désormais enregistré avec le nom et l'extension retournés #2134
- Un mail sécurisé protégé par mot de passe n'est plus marqué comme 'lu' tant que le mot de passe n'a pas été saisi #2410
- Un mail sécurisé n'était pas envoyé lorsque le champ configuré comme titre dans le studio était de type fichier #1880
- Il n'est plus possible de créer une association de connecteur sans préciser le type de dossier #2417
- Le bouton `Retamponner l'acte et les annexes` n'est plus présent après une annulation tdt actes #2264
- Correction de l'arrondi de `Age du premier enregistrement de la table journal` du test du système #2231
- Suppression d'un warning lors d'un dépôt `depot-pastell` si les fichiers annexes ne sont pas présents #2411
- L'envoi d'un mail sécurisé sans connecteur associé échoue désormais avant d'alimenter la liste des envois #1721
- Suppression d'un warning lors de la récupération iParapheur quand le champ annotation est absent de l'historique #2428
- Ajout des champs `Destinataire(s)` et `Copie à` manquants dans les formulaires destinataire de mails sécurisés #2366
- Le rate limit sur les tentatives de connexion n'était pas assez restrictif #2202
- Correction de l'encodage des espaces dans l'URL du connecteur `dépôt WebDAV` #1761

## [4.1.16] - 2026-03-02

### Corrections

- Les droits de lecture au lieu d'édition sont désormais requis pour consulter un document par API #2228
- Correction de l'erreur "droits insuffisants" lors de l'accès à un événement versé dans le journal historique #2091
- Correction de l'envoi du Content-Type des fichiers uploadés #2188
- Correction de la perte des headers HTTP lors de l'envoi de fichiers multiples #2187
- Correction du tri des entités dans `RoleUtilisateur::getArbreFille` (tri numérique au lieu de lexicographique) #2029
- Correction d'un warning sur la page d'import d'agents de l'entité racine #2401
- Suppression de la valeur inutile "Collectivite" dans la liste des types de dossiers des notifications #2191
- Suppression des clés `collectivite-properties`,`herited-properties` jamais utilisées et de
  `DocumentTypeHTML::displaySelectWithCollectivite` #2191
- Correction du serveur d'exemple dans le connecteur cloudooo (déprécié en 5.0.0) #1963
- Correction du séparateur CSV dans l'import de l'annuaire mails sécurisés (désormais `,`) #2216

## [4.1.15] - 2026-02-02

**Ce patch corrige des failles de sécurité**

### Ajouts

- Ajout de la variable d'environnement `ARCHIVE_CREATION_TIMEOUT` pour définir le temps maximum
  (1200 secondes par défaut) pour la création d'une archive #2386

### Évolutions

- Types de dossiers issus du studio : Permettre de supprimer un dossier en état `erreur-envoie-sae` #2158
- Récupération des arriérés pes de s2low : Pour les pes dans l'état 'Information disponible',
  si la date de fin de la période de récupération est comprise dans les 15 derniers jours,
  elle ne sera pas prise en compte au profit de la date J-15 #2399

### Corrections

- Corrige une erreur qui survenait lors du passage d'un mauvais identifiant dans certaines pages de gestion
  utilisateurs #2379
- Les pages ne sont plus indexées sur les moteurs de recherche #2369
- Certains fichiers envoyés par API n'étaient pas correctement supprimés dans le répertoire temporaire #2396
- Amélioration de la génération d'une archive en mode ZIP utilisant des expressions xpath #2382
- Ajout de `CURLOPT_TIMEOUT` de 60 secondes pour les appels S2low #2083
- Lors de la réponse à un mail sécurisé, le bouton pour supprimer une pièce jointe ne fonctionnait pas #2226

### Sécurité

- Faille XSRF #2373
- Faille de création/écrasement de fichier arbitraire
  (CVSS 8.8 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H) #2374
- Faille XSS #2375
- Possibilité de récupérer la liste des entités sans avoir les bonnes permissions #2397

## [4.1.14] - 2025-11-10

### Ajouts

- La liste des packs activés est visible via la commande `app:system:healthcheck` #2222

### Corrections

- Améliorations de sécurité #2343
- Les liens de redirection après connexion étaient mal interprétés lorsqu'ils contenaient des caractères spéciaux #2311
- L'action MailSec `Renvoyer` envoie uniquement aux destinataires n'ayant pas ouvert le mail initial #1206
- Ordonner la télétransmission ne fonctionnait plus sur les navigateurs basés sur Chromium #2360
- La récupération de dossiers iParapheur contenant des caractères spéciaux dans le titre renvoyait une erreur #2329

## [4.1.13] - 2025-10-14

### Évolutions

- Ajout du champ 'Métadonnées parapheur (JSON)' pour les types de dossiers `document-autorisation-urbanisme`,
  `rh-bulletin-salaire` et `rh-document-individuel` #2324

### Corrections

- Amélioration des headers #2338
- Il n'y a plus de modification du dernier état (table `document_entite`) lors de plusieurs tentatives
  d'action identique en erreur sur un document #2333

## [4.1.12] - 2025-09-08

### Corrections

- Permet le téléchargement des fichiers volumineux depuis l'interface #2271
- Empêcher la récupération des factures Chorus pro de l'espace factures de travaux lorsqu'elles sont au statut
  'suspendu' ou 'À recycler' #2273
- Le Code du service destinataire n'était plus renseigné pour les factures de l'espace factures de travaux.
  (au retour du service rechercherFactureTravaux, `codeServiceExecutant` au lieu de `identifiantServiceExecutant`) #2282
- Correction d'un bug empêchant à un utilisateur de se créer un token d'API #2182
- La récupération de l'historique du parapheur FAST renvoyait une erreur lorsqu'il n'y avait qu'un élément #2296

## [4.1.11] - 2025-07-15

### Évolutions

- L'email de l'agent n'est plus obligatoire dans le flux "Bulletin de salaire" du pack RH #2265

### Corrections

- Empêche la suppression d'une entité si elle possède encore des associations #2270

## [4.1.10] - 2025-06-10

### Corrections

- La permission `connecteur:action` n'était pas utilisée sur l'API `/api/v2/entite/:entityId/flux/:fluxId/action` #2253
- Améliorations de sécurité #2260 #2261 #2262

## [4.1.9] - 2025-04-14

### Corrections

- La récupération d'un fichier par API renvoyait une mauvaise erreur sur un dossier inexistant #2247
- Il n'y avait que 10 entités et bureaux disponibles pour la sélection dans le connecteur `recup-fin-parapheur` #2243
- Le lien de téléchargement d'un fichier était incorrect #2229
- La génération d'une archive SEDA qui prenait plus de 60 secondes renvoyait une erreur #2249

## [4.1.8] - 2025-03-10

### Ajouts

- Droit `connecteur:action` permettant d'exécuter des actions sur les connecteurs. Désactivé par défaut #2194

### Évolutions

- Changement du commentaire et ajout d'une valeur par défaut sur la taille des blocs à envoyer à asalae #2214

### Corrections

- Remplacement du cookie de session après authentification #2198
- Suppression de headers inutiles #2197
- Le paramètre `id_token_hint` n'était pas envoyé lors d'une déconnexion avec un connecteur OIDC #2235
- Il était possible de modifier l'entité mère d'une entité via l'API #2240

## [4.1.7] - 2025-02-11

### Ajouts

- Ajout du supplément de récupération des arriérés pes de s2low #2213

### Corrections

- Le connecteur de récupération des arriérés actes de s2low ne fonctionnait pas avec un login/mdp #2221
- Modification des libellés des dates du connecteur de récupération des arriérés actes de s2low #2217
- Il manquait un état d'erreur dans le cas "Impossible de changer le status de la transaction"
  lors de la récupération d'arriérés s2low #2225
- Il était possible de créer un connecteur d'entité au niveau de l'entité racine même si la fonctionnalité était
  désactivée #2224

## [4.1.6] - 2025-01-28

### Évolutions

- Il est maintenant possible de définir des connecteurs d'entités au niveau de l'entité racine #2157
  (fonctionnalité activable désactivée par défaut).

### Corrections

- Corrections orthographiques sur récupération des arriérés actes de s2low #2215
- Passage des cookies de Samesite None à Lax #1440
- Améliorations de sécurité #2196

## [4.1.5] - 2025-01-13

### Ajouts

- Ajout du supplément de récupération des arriérés actes de s2low #2057

### Évolutions

- Paramètre d'étape SAE permettant de continuer le cheminement d'un dossier après un refus #2144

### Corrections

- Corrections orthographiques #2183 #2184
- Dans certains cas, le zip temporaire généré lors du téléchargement de tous les fichiers depuis l'interface
  n'était pas supprimé après récupération par l'utilisateur #2186
- Le mot de passe n'apparaît plus lorsque l'on fait entrée sur la page de connexion #2146
- Le bouton pour afficher le mot de passe sur la page de connexion ne déclenche plus l'authentification #2173

## [4.1.4] - 2024-12-09

### Évolutions

- Lors d'une nouvelle installation les droits contenant `-destinataire:` ou `-reponse:` ne sont plus cochés par défaut
  pour le rôle admin #2155
- Le script `installation/create-admin.php` est remplacé par la commande `app:user:create-admin-user` #2155
- Le script `installation/create-role-admin.php` est remplacé par la commande `app:user:refresh-role-admin` #2155
- Ajout de la commande `app:user:update-user-email` #2155
- Ajout de la commande `app:user:delete-user` #2155

### Corrections

- Mise à jour des fréquences par défaut #2166
- Modification du libellé `Document original` en `Document d'origine` #2168

## [4.1.3] - 2024-11-12

### Évolutions

- Studio, Gestion des éléments du formulaire : Ajout d'un indicateur `Identifiant en doublon`
  (Cet élément du formulaire est déjà automatiquement créé via une étape du cheminement.
  Il ne doit pas être créé manuellement.) #989
- Étape Signature, Récupération des Métadonnées de sortie du iParapheur #1083
- Ajout du viewer de métadonnées json au format {"cle1":"valeur1","cle2":"valeur2",...} #1083
- Il manquait les annexes de sortie dans le cas d'un rejet iParapheur sur l'étape signature #2149

### Corrections

- Il manquait acte_unique_id sur l'étape tdt_actes pour avoir le lien "URL de l'acte" des Actes réponse préfecture #2130
- Il manquait l'onglet 'Réponses de la préfecture' sur l'étape tdt_actes #2130
- Depuis Parapheur V5 les annexes entrée/sortie ne sont plus ordonnées.
  On se base maintenant sur le hash pour les distinguer #2149
- Correction d'un log d'erreur SplitFile #1666
- Les SIPs n'étaient pas acceptés par vitam #2167

## [4.1.2] - 2024-10-22

### Corrections

- La récupération des acquittements et ATR d'asalae renvoyait un code d'erreur 404 #2150

## [4.1.1] - 2024-10-14

### Ajouts

- Ajout d'un cron pour purger les chunks #2097
- Ajout d'un index sur `id_d` dans la table `document_email` #2136

### Corrections

- Conservation des champs mots de passe lors de l'édition d'un formulaire #1701
- Health check : si le journal est vide, la date du premier enregistrement est de 0 jours #1999
- Les expressions xpath ne fonctionnaient pas sur les éléments ayant un namespace sans préfixe #2086
- Il n'était pas possible d'avoir d'espace dans l'identifiant du service versant sur asalae #1683
- Suppression des chunks temporaires après l'envoi en SAE #2103
- Connecteur CPP : La liste des services n'est plus limitée à 10.
  Via l'API Pastell, on peut utiliser les paramètres `pageCourante` et `nbResultatsParPage`
  pour l'externalData `service_destinataire_libelle` #2090

## [4.1.0] - 2024-09-27

***Cette version nécessite une mise à jour du générateur SEDA en 1.1.0***

### Ajouts

- Connecteurs :
  - Connecteur de purge global : Possibilité de sélectionner une entité et ses entités filles #1704
  - Connecteur LDAP : Permettre la configuration des attributs nom, prénom et email #1975
  - Expression twig : Ajout de la fonction jsonpath_array pour récupérer des listes de données
    (Connecteurs Transformation et Générateur SEDA) #1376
  - Connecteur Transformation : Ajout d'un fichier de configuration #2021
  - Connecteur iparapheur : Possibilité d'envoyer des PES PJ autonomes vers iparapheur (iparapheur >=v5) #644
  - Connecteurs Générateurs SEDA :
    - Ajout du connecteur Générateur SEDA Vitam (SEDA 2.2) #1984
    - Possibilité d'ajouter des méta-données entité, utilisateur, document
      (Voir "Liste des métadonnées communes à tous les types de dossier" au niveau du connecteur) #1397
    - Permettre d'utiliser le champ Données JSON #2098
  - Connecteur Fast Parapheur :
    - Récupération via l'API Fast des circuits disponibles #1912
    - Récupération du bordereau de signature #1925
    - Récupération du message de refus lors du rejet #1391
    - Connecteur Fast Tdt :
      - Récupération de l'acte tamponné #1558
      - Possibilité d'envoyer en mode préparation #1541
- Nouveaux Types de dossiers issus du studio (voir aussi Dépréciations au profit de ...) :
  - Ajout de Dossier de séance (archivage) `ls-dossier-seance` #1946
  - Ajout de Helios PES PJ `ls-helios-pj` pour envoyer des PES PJ autonomes vers iparapheur (iparapheur >=v5) #2034
  - Ajout de Document `ls-document` (identique à `ls-document-pdf` sans restriction sur le type de fichier) #2018
- Types de dossier personnalisés (studio) :
  - Ajout du contrôle d'expression régulière pour valider le format d'un champ textarea #1967
  - Ajustement de la zone de sélection dans la gestion d'éléments #1281
  - Nouvelle étape pour définir des `Transformation fixe` (de la forme `id_element:expression_twig`) #1979
  - Possibilité d'afficher le contenu d'un type de dossier sur un seul onglet en consultation #1980
  - Possibilité de définir des restrictions sur la disponibilité d'étapes studio (interne cf `restriction_pack`) #2095
- Étape Signature des types de dossiers issus du studio :
  - Ajout de l'option de co-signature #684
  - Ajout des champs annotations publiques et privées pour l'envoi vers iparapheur #1883
  - Ajout du champ 'Date de dernière signature' sur l'onglet Signature #2005
- Étape tdt_actes des types de dossiers issus du studio :
  - Ajout du contrôle sur le total des fichiers Acte et Annexes < 157.29 MB #1602
  - Possibilité de dupliquer un acte #499
- Étape tdt_helios des types de dossiers issus du studio :
  - Ajout du contrôle sur la taille du fichier PES ALLER < 128 MB #1602
  - Ajout de la possibilité de définir le champ "Objet PES ALLER" (prend la valeur NomFic du Fichier PES) #1969
  - L'extraction des informations du PES ALLER se fait sur le onchange du Fichier PES ALLER, (suppression des actions
    `helios-pre-extraction` et `helios-extraction` et dépréciation de la classe TdTExtractionHelios) #2084
  - Ajout de l'extraction de la balise `MtBordHt` PesRecette ou `MtBordHT` PesDepense #2084
- Étape Mail sécurisé des types de dossiers issus du studio :
  - Ajout d'un fichier pdf 'Accusé de notification' #1128
  - Les champs indexés dans le flux de réponse sont affichés dans le récapitulatif du mail sécurisé
    sans avoir besoin de visualiser la réponse (mail sécurisé avec réponse) #2073
- Autres :
  - Possibilité de créer un utilisateur exclusivement API et de gérer ses tokens via l'administrateur de son entité #1943
  - Possibilité d'envoyer des fichiers lourds en chunk par API
    (`POST /entite/:id_e/document/:id_d/chunk/:field/:number`) #1350
  - Ajout d'un captcha avant la lecture d'un mail sécurisé #942
  - Ajout dans le journal du nom du document consulté par mail #2076
  - Sur la page d'un connecteur, ajout du numéro d'entité des types de dossiers utilisant ce connecteur #2041

### Évolutions

- Le dossier poursuit son cheminement même s'il n'y a pas de connecteur associé pour une étape de transformation #1981
- Harmonisation des libellés des types de dossiers et de leurs classements #1897
- Indicateur des utilisateurs désactivés dans la liste des utilisateurs #2048
- Renommage des fichiers ayant le même nom dans les champs fichiers multiples lors du téléchargement #2052
- Modification du type de dossier `gfc-dossier` #1931
- Les connecteurs "Fast TdT", "Fast parapheur", "Vitam", "Générateur SEDA Vitam (SEDA 2.1)" et
  "Générateur SEDA Vitam (SEDA 2.2)" sont désormais soumis à activation

### Corrections

- Correction des entités affichées dans la liste déroulante de l'entête pour les utilisateurs ayant un rôle 'aucun
  droit' #1919
- Les utilisateurs désactivés ne reçoivent plus les notifications #2100
- Correction du format xml d'import et d'export de collectivités #2051
- Suppression de la mention d'erreur lors de l'action voir sur un connecteur de transformation non configuré #1770
- Passage en état `transformation-error` lorsqu'il y a une erreur lors de la transformation pour générer un élément #2013
- Le bouton "Traitement par lot" n'apparaît plus si le type de dossier n'est pas sélectionné #2082
- Les doublons de destinataires de mail sécurisé (to, cc, bcc) ne sont plus comptés dans le décompte total #2056
- Il manquait `modification-no-change-etat: true` pour l'état `send-tdt-erreur` de l'étape `tdt_actes` #2121
- Prise en compte des valeurs par défaut `default` définies dans le yml pour les connecteurs #1938
- La valeur "0" est désormais valide pour les champs texte obligatoires #2123

### Dépréciations

- Le connecteur 'Bordereau SEDA NG' est déprécié au profit des connecteurs 'Générateur SEDA' #1664

### Dépréciations au profit de nouveaux types de dossiers issus du studio

- `mailsec` est déprécié au profit du nouveau type de dossier issu du studio `ls-mailsec` #1978
- `mailsec-bidir` est déprécié au profit du nouveau type de dossier issu du studio `ls-mailsec-bidir` #1978
- `commande-generique` est déprécié au profit du nouveau type de dossier issu du studio `ls-commande` #1968
- `pdf-generique` et `document-a-signer` sont dépréciés au profit du nouveau type de dossier issu du studio
  `ls-document-pdf` #1870
- `helios-generique` et `helios-automatique` sont dépréciés au profit du nouveau type de dossier issu du studio
  `ls-helios` #1969
- `actes-generique` et `actes-automatique` sont dépréciés au profit du nouveau type de dossier issu du studio
  `ls-actes` #1967

## [4.0.32] - 2026-06-01

### Corrections

- Un utilisateur qui n'a pas le droit `utilisateur:lecture` ne pouvait pas ajouter/modifier ses notifications #2466

### Sécurité

- Faille d'exécution de commande shell
  (CVSS 7.2 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:H/UI:N/S:U/C:H/I:H/A:H) #2465
- Faille XSS #2468

## [4.0.31] - 2026-05-04

### Corrections

- Les identifiants de champs ne peuvent plus commencer par un chiffre (erreur Twig lors de la génération de bordereaux
  SEDA) #2161
- Correction de l'extraction des données pour les fichiers PES de type PJ dans le flux pes-marche #2172
- Bloquer la suppression d'une entité si des contacts ou groupes existent dans son annuaire #2432
- Lors de la suppression d'une entité, nettoyer les rôles d'annuaire et notifications associés #2432
- Lors de la suppression d'un utilisateur, nettoyer les notifications, tokens API et demandes de changement d'email
  associés #2434
- Lors de la suppression d'un connecteur, nettoyer les fréquences de connecteur associées #2435
- Lors de la suppression d'un document, nettoyer les notifications en attente d'envoi associées #2436
- Lors de la suppression d'une tâche automatique, nettoyer les workers associés #2438
- Lors de la suppression d'un groupe d'annuaire, nettoyer les appartenances des contacts associés #2439
- Mise à jour du mail dans `notifications_digest` à la modification #2442
- Correction d'un commentaire du connecteur mailsec #2459

## [4.0.30] - 2026-04-07

### Corrections

- Il manquait des contrôles pour l'évolution en 4.0.6
  "Seul l'utilisateur peut gérer ses notifications, l'administrateur n'a plus les droits #1886" #2402
- Les boutons `Exporter` et `Traitement par lot` apparaissaient si on changeait de page sans avoir fait de recherche #1425
- En signature PAdES via iParapheur, le fichier signé est désormais enregistré avec le nom et l'extension retournés #2134
- Un mail sécurisé protégé par mot de passe n'est plus marqué comme 'lu' tant que le mot de passe n'a pas été saisi #2410
- Un mail sécurisé n'était pas envoyé lorsque le champ configuré comme titre dans le studio était de type fichier #1880
- Il n'est plus possible de créer une association de connecteur sans préciser le type de dossier #2417
- Le bouton `Retamponner l'acte et les annexes` n'est plus présent après une annulation tdt actes #2264
- Correction de l'arrondi de `Age du premier enregistrement de la table journal` du test du système #2231
- Suppression d'un warning lors d'un dépôt `depot-pastell` si les fichiers annexes ne sont pas présents #2411
- L'envoi d'un mail sécurisé sans connecteur associé échoue désormais avant d'alimenter la liste des envois #1721
- Suppression d'un warning lors de la récupération iParapheur quand le champ annotation est absent de l'historique #2428
- Ajout des champs `Destinataire(s)` et `Copie à` manquants dans les formulaires destinataire de mails sécurisés #2366
- Le rate limit sur les tentatives de connexion n'était pas assez restrictif #2202
- Correction de l'encodage des espaces dans l'URL du connecteur `dépôt WebDAV` #1761

## [4.0.29] - 2026-03-02

### Corrections

- Les droits de lecture au lieu d'édition sont désormais requis pour consulter un document par API #2228
- Correction de l'erreur "droits insuffisants" lors de l'accès à un événement versé dans le journal historique #2091
- Correction de l'envoi du Content-Type des fichiers uploadés #2188
- Correction de la perte des headers HTTP lors de l'envoi de fichiers multiples #2187
- Correction du tri des entités dans `RoleUtilisateur::getArbreFille` (tri numérique au lieu de lexicographique) #2029
- Correction d'un warning sur la page d'import d'agents de l'entité racine #2401
- Suppression de la valeur inutile "Collectivite" dans la liste des types de dossiers des notifications #2191
- Suppression des clés `collectivite-properties`,`herited-properties` jamais utilisées et de
  `DocumentTypeHTML::displaySelectWithCollectivite` #2191
- Correction du serveur d'exemple dans le connecteur cloudooo (déprécié en 5.0.0) #1963

## [4.0.28] - 2026-02-02

**Ce patch corrige des failles de sécurité**

### Ajouts

- Ajout de la variable d'environnement `ARCHIVE_CREATION_TIMEOUT` pour définir le temps maximum
  (1200 secondes par défaut) pour la création d'une archive #2386

### Évolutions

- Types de dossiers issus du studio : Permettre de supprimer un dossier en état `erreur-envoie-sae` #2158

### Corrections

- Corrige une erreur qui survenait lors du passage d'un mauvais identifiant dans certaines pages de gestion
  utilisateurs #2379
- Les pages ne sont plus indexées sur les moteurs de recherche #2369
- Certains fichiers envoyés par API n'étaient pas correctement supprimés dans le répertoire temporaire #2396
- Amélioration de la génération d'une archive en mode ZIP utilisant des expressions xpath #2382
- Ajout de `CURLOPT_TIMEOUT` de 60 secondes pour les appels S2low #2083
- Lors de la réponse à un mail sécurisé, le bouton pour supprimer une pièce jointe ne fonctionnait pas #2226

### Sécurité

- Faille XSRF #2373
- Faille de création/écrasement de fichier arbitraire
  (CVSS 8.8 - criticité HAUTE - CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H) #2374
- Faille XSS #2375
- Possibilité de récupérer la liste des entités sans avoir les bonnes permissions #2397

## [4.0.27] - 2025-11-10

### Ajouts

- La liste des packs activés est visible via la commande `app:system:healthcheck` #2222

### Corrections

- L'action MailSec `Renvoyer` envoie uniquement aux destinataires n'ayant pas ouvert le mail initial #1206
- Ordonner la télétransmission ne fonctionnait plus sur les navigateurs basés sur Chromium #2360
- La récupération de dossiers iParapheur contenant des caractères spéciaux dans le titre renvoyait une erreur #2329

## [4.0.26] - 2025-10-13

### Évolutions

- Ajout du champ 'Métadonnées parapheur (JSON)' pour les types de dossiers `document-autorisation-urbanisme`,
  `rh-bulletin-salaire` et `rh-document-individuel` #2324

### Corrections

- Amélioration des headers #2338
- Il n'y a plus de modification du dernier état (table `document_entite`) lors de plusieurs tentatives
  d'action identique en erreur sur un document #2333

## [4.0.25] - 2025-09-08

### Corrections

- Permet le téléchargement des fichiers volumineux depuis l'interface #2271
- Empêcher la récupération des factures Chorus pro de l'espace factures de travaux lorsqu'elles sont au statut
  'suspendu' ou 'À recycler' #2273
- Le Code du service destinataire n'était plus renseigné pour les factures de l'espace factures de travaux.
  (au retour du service rechercherFactureTravaux, `codeServiceExecutant` au lieu de `identifiantServiceExecutant`) #2282

## [4.0.24] - 2025-07-15

### Évolutions

- L'email de l'agent n'est plus obligatoire dans le flux "Bulletin de salaire" du pack RH #2265

### Corrections

- Empêche la suppression d'une entité si elle possède encore des associations #2270

## [4.0.23] - 2025-06-10

### Corrections

- Améliorations de sécurité #2260 #2261 #2262

## [4.0.22] - 2025-04-14

### Corrections

- Il n'y avait que 10 entités et bureaux disponibles pour la sélection dans le connecteur `recup-fin-parapheur` #2243
- Le lien de téléchargement d'un fichier était incorrect #2229
- La génération d'une archive SEDA qui prenait plus de 60 secondes renvoyait une erreur #2249

## [4.0.21] - 2025-03-10

### Évolutions

- Changement du commentaire et ajout d'une valeur par défaut sur la taille des blocs à envoyer à asalae #2214

### Corrections

- Remplacement du cookie de session après authentification #2198
- Suppression de headers inutiles #2197
- Le paramètre `id_token_hint` n'était pas envoyé lors d'une déconnexion avec un connecteur OIDC #2235
- Il était possible de modifier l'entité mère d'une entité via l'API #2240

## [4.0.20] - 2025-01-28

### Corrections

- Passage des cookies de Samesite None à Lax #1440
- Améliorations de sécurité #2196

## [4.0.19] - 2025-01-13

### Corrections

- Corrections orthographiques #2183 #2184
- Dans certains cas, le zip temporaire généré lors du téléchargement de tous les fichiers depuis l'interface
  n'était pas supprimé après récupération par l'utilisateur #2186

## [4.0.18] - 2024-11-12

### Évolutions

- Il manquait les annexes de sortie dans le cas d'un rejet iParapheur sur l'étape signature #2149

### Corrections

- Depuis Parapheur V5 les annexes entrée/sortie ne sont plus ordonnées.
  On se base maintenant sur le hash pour les distinguer #2149
- Correction d'un log d'erreur SplitFile #1666
- Les SIPs n'étaient pas acceptés par vitam #2167

## [4.0.17] - 2024-10-22

### Corrections

- La récupération des acquittements et ATR d'asalae renvoyait un code d'erreur 404 #2150

## [4.0.16] - 2024-10-14

### Ajouts

- Ajout d'un cron pour purger les chunks #2097
- Ajout d'un index sur `id_d` dans la table `document_email` #2136

### Corrections

- Les expressions xpath ne fonctionnaient pas sur les éléments ayant un namespace sans préfixe #2086
- Il n'était pas possible d'avoir d'espace dans l'identifiant du service versant sur asalae #1683
- Suppression des chunks temporaires après l'envoi en SAE #2103
- Connecteur CPP : La liste des services n'est plus limitée à 10.
  Via l'API Pastell, on peut utiliser les paramètres `pageCourante` et `nbResultatsParPage`
  pour l'externalData `service_destinataire_libelle` #2090

## [4.0.15] - 2024-08-12

### Évolutions

- Révision du fonctionnement du rate limiter #2072
- Ajout du champ `iparapheur_sous_type` externalData accessible via API sur le connecteur iparapheur
  (`GET /entite/:id_e/connecteur/:id_ce/externalData/iparapheur_sous_type`) #1930

### Corrections

- Mise à jour du service seda-generator en version 1.0.5
  (La propriété "AlgorithmIdentifier" n'était pas utilisée sur le template 2.2 asalae)
- Connecteur `recup-parapheur` : Retrait de enum Type #2071
- Les fichiers commençant par un point ou un tiret ne pouvaient pas être archivés #2078
- Le message d'erreur de s2low sur les transactions en erreur était mal encodé #1282

## [4.0.14] - 2024-06-10

### Évolutions

- Permettre de récupérer les aractes sur fast même si le numéro d'acte contient un tiret #2061
- Permettre de définir la variable de vérification du rate limiter (par défaut, il s'agit de l'IP) #2065
  - En cas d'utilisation d'un header de la requête, préfixer par `HTTP_`, remplacer les `-` par des `_` et tout mettre
    en majuscule.
  - Exemple : Header `X-Forwarded-For` => `HTTP_X_FORWARDED_FOR`
- Mise à jour du service seda-generator en version 1.0.4
  (Permettre d'utiliser "SystemId" pour les rattachements des AU sur vitam)

### Corrections

- Il n'était pas possible de déposer des fichiers de plus de 200MB par API même avec la configuration adéquate #2064
- Ajout du paramètre noproxy au healthcheck du container applicatif #2063
- Connecteur `recup-parapheur` : L'ajout de nouvelles métadonnées pour la balise `<significantPropertiesType>` dans le
  fichier premis du iparapheur à partir des versions 5.0.25 et 5.1.3 est ignoré et ne génère pas le message d'erreur
  "The data must belong to a backed enumeration of type Pastell\Client\IparapheurV5\Model\SignificantPropertyType" #2068

## [4.0.13] - 2024-04-15

***Cette version nécessite une mise à jour du générateur SEDA en 1.0.3***

### Évolutions

- flux "Actes publication" `ls-actes-publication` : Ajout des Annexes `document_annexes` (Fichiers multiples pdf) #1905
- Le titre du dossier est tronqué lors de l'envoi à iparapheur si sa taille dépasse 255 bytes #2012

### Corrections

- Générateur SEDA Asalae : Précision des libellés des propriétés spécifiques des objets d'archives #1745
- La visionneuse PESViewerVisionneuse n'était plus fonctionnelle pour les documents (Fichier PES de flux studio).
  (régression de la version 4.0.0) #2030
- Générateur SEDA Asalae : Renommage des fichiers en cas de doublon pour éviter l'erreur Asalae #1933
- L'import des associations sur l'entité racine ne fonctionnait pas #2045
- L'ordre des entités (dénomination au lieu de `id_e`) lors de l'import provoquait des erreurs
  `L'entité mère est inconnue` #2049
- L'action d'envoi d'un PES à l'archivage renvoyait un warning si la balise `BlocPiece` ne contenait pas de balise
  `InfoPce` (dans le cas de l'utilisation d'un connecteur Bordereau SEDA - seda-ng) #2050
- Définition de studio : Il y avait une erreur pour les valeurs par défaut des Zones de texte multilignes #2002
- La balise `MessageDigest` était mal écrite dans les bordereaux SEDA à destination de Vitam #2035
- Connecteur iParapheur : Il y avait un warning pour la sélection d'un type en cas de problème de connexion #2027

## [4.0.12] - 2024-02-12

### Évolutions

- Possibilité de mettre un type de document spécifique ainsi que des métadonnées GED sur les dépôts CMIS #1503

### Corrections

- Certains rapports d'acquittement Helios ne pouvaient pas être ouverts #1993
- `commande-generique`, le document passe en état `termine` après l'acceptation du SAE #2006
- Passage en état `send-signature-error` s'il y a une erreur lors de l'envoi d'un dossier au iparapheur #2000
- Studio : Les editable-content n'étaient pas corrects dans le cas de plusieurs étapes signature #2000
- Notion de Supplément `suppl_` pour les "non pack" #1998

## [4.0.11] - 2024-01-15

### Évolutions

- Ajout du `suppl_recup_fin_parapheur` : Connecteur `recup-fin-parapheur` et type de dossier `ls-recup-parapheur`
  (iparapheur >=v5.0.20)
- Ajout du `suppl_recup_parapheur_corbeille_connector` : Connecteur `recup-parapheur-corbeille` (iparapheur >=v5.0.20)

### Corrections

- Correction d'erreur à l'importation de configuration d'une entité comportant des connecteurs globaux #1961
- Permettre la modification du niveau d'entropie des mots de passe #1985

## [4.0.10] - 2023-12-11

***Cette version nécessite une mise à jour du générateur SEDA en 1.0.2***

### Évolutions

- Le titre du dossier est envoyé sur le parapheur Fast #1936
- Générateurs SEDA: Prise en compte AppraisalRule, AccessRestrictionRule et ContentDescription au niveau des fichiers #1956
- Prise en compte de %ENTITE% (nom de l'entité) pour le nom de l'émetteur du connecteur Mail sécurisé #1971

### Corrections

- Contrôle sur les fichiers zip glanés (en cas d'erreur, le fichier est déplacé et le connecteur n'est pas verrouillé) #1645
- Il y avait un caractère \r à la fin des valeurs des champs de type liste déroulante générés via le studio #1890
- Définition de studio:
  il n'était pas possible de sélectionner une valeur par défaut lorsque la liste déroulante était définie sans clés #1890

## [4.0.9] - 2023-11-13

### Évolutions

- La vérification de la compatibilité des versions accepte désormais les versions mineures et patchs supérieurs à la
  version demandée #1277
- Connecteur de modification en masse: Ajout de la sélection "n'est pas passé par l'état" #1574
- Ajout de la commande de dissociation d'un connecteur global `app:connector:dissociate --type [--dry-run]` #1865
- Les champs "Entité" et "Type de dossier" sont obligatoires pour valider un connecteur de stats #1549
- Le champ "Fichier CSV" n'est plus modifiable dans le connecteur de stats #1549

### Corrections

- Mise à jour des exemples d'URL dans les commentaires des connecteurs CPP #1885
- Précision du libellé de pastell_module_name du connecteur recup-parapheur #1918
- Glaneur : correction syntaxe noms des champs et commentaires #1921
- Redirection sur la page de connexion si l'utilisateur est existant sur pastell mais pas dans le ldap #1859
- La description des unités d'archives n'apparaissait pas #1878

## [4.0.8] - 2023-10-09

### Évolutions

- Il n'est plus possible de créer des flux studio commençant par `ls-` #1906
- `commande-generique`: ajout de l'envoi SAE avec possibilité après l'état termine #1910
- Ajout de la commande API pour supprimer un fichier de connecteur
  `DELETE entite/:id_e/connecteur/:id_ce/file/:field_name[/:file_num]` #1819

### Corrections

- L'action 'verser à la GED' restait possible sans tenir compte de l'état du document Hélios générique
  (régression 4.0.3 #1736) #1920
- Il est désormais possible de supprimer un dossier après une erreur irrécupérable lors d'un dépôt GED #1888
- Les tables spécifiques des extensions étaient supprimées au redémarrage de l'application #1927
- Connecteur Mail sécurisé, `Tester l'envoi à Reply-To` retournait une erreur #1908
- Ajout d'une classe CSS `table-break-content` pour forcer le retour à la ligne des contenus de table trop grands #1710
- Les jobs exécutés par le daemon devenaient des processus zombies #1922

### Dépréciations

- La fonction `DonneesFormulaire::copyAllFiles()` est dépréciée #1831

## [4.0.7] - 2023-09-11

### Évolutions

- La recherche avancée permet de chercher avec l'état `Erreur fatale` #1655
- Permettre de définir des scopes supplémentaires lors de la récupération des données des utilisateurs en utilisant
  le connecteur OIDC #1903

### Corrections

- Modification des noms des boutons d'actions du connecteur recup-parapheur #1877
- L'état `send-tdt-erreur` permet maintenant la modification du `Numéro de l'acte` et la suppression pour les flux
  studio #1691
- Il n'était pas possible de supprimer des dossiers en état "Erreur lors de la vérification du statut de signature" #1894
- La définition de fréquence pour les connecteurs de type pdf-relance (Relance mail sécurisé) est maintenant prise en
  compte #1442
- La `date de publication` n'était pas modifiable sur les flux studio avec étape `Envoi à la préfecture` pour les étapes
  manuelles #1767

### Suppressions

- Connecteur `Dépôt local` qui n'est plus fonctionnel depuis la 4.0.0 #1861

## [4.0.6] - 2023-08-14

### Évolutions

- Uniformisation des noms de dossiers d'archivage #1802
- Les types de dossiers sont triés par pack dans la configuration (association) d'un nouveau type de dossier #1802
- Le script `installation/force-delete-module.php` est remplacé par la commande `app:module:force-delete-module`. Les
  associations aux connecteurs sont maintenant bien supprimées même s'il n'existe pas de document pour le type de
  dossier #1284
- Seul l'utilisateur peut gérer ses notifications, l'administrateur n'a plus les droits #1886
- Le script de changement d'état d'un ensemble de documents (3.1) est disponible en commande
  `app:module:set-new-status-document-batch` #1893

### Corrections

- Problème d'affichage des métadonnées dans les propriétés spécifiques des générateurs SEDA #1879
- Des dépréciations pouvaient s'afficher par API lors de l'utilisation de CAS en mode debug #1881
- Correction d'une faute d'orthographe dans le message après avoir re-tamponné un acte #1875
- Uniformisation du formulaire de création d'entité avec le formulaire de création d'utilisateur #1681
- Dans un flux studio, la propriété `is_equal` de plusieurs étapes de même type prend en compte le numéro de l'étape #1891

## [4.0.5] - 2023-07-10

### Évolutions

- L'action `Extraction de l'archive` étant automatique, le bouton n'est plus visible pour le flux
  `Pièces de marchés par étapes` #1835
- Il est possible de générer des UUID à la place des 7 caractères actuels pour les identifiants des nouveaux dossiers #1098
- Le script `installation/test-last-job.php` est remplacé par la commande `bin/console app:daemon:notify-check`
  (Modification des notifications d'alerte du gestionnaire des tâches automatiques) #1810

### Corrections

- La saisie de texte dans un champ de type `fichier` à la création d'un dossier sur API provoque un message d'erreur #1780
- Il n'était pas possible d'envoyer un fichier de métadonnées JSON à iparapheur avec le flux `Document PDF` #1868

## [4.0.4] - 2023-06-23

### Corrections

- Gestion des URL non standards des mails sécurisés de Pastell v3

## [4.0.3] - 2023-06-12

***Cette version nécessite une mise à jour du générateur SEDA en 1.0.1***

### Évolutions

- Le démon et les workers sont lancés par une commande Symfony #1854
- Lorsqu'un document pdf générique est dans l'état traitement terminé, la modification reste possible pour envoi au SAE #1840
- L'utilisateur peut gérer ses tokens via l'API #1785
- Les URL des générateurs SEDA de la 3.1 sont remplacées par l'adresse http://seda-generator #1853
- Sur un flux avec une étape de mail sécurisé, le champ `Destinataire(s)` n'est plus obligatoire,
  il faut au minimum remplir un des champs suivants : `Destinataire(s)`, `Copie à` ou `Copie cachée à` #1629

### Corrections

- Le job programmé des actions ne devant pas lancer l'action automatique suivante (`updateJobQueueAfterExecution` à false)
  n'était pas supprimé après l'exécution (ex: traitement par lot de réouverture) #1828
- L'action `Transmettre au TdT` n'était pas possible lorsque l'on cochait l'étape dans le formulaire après réception de
  la signature sur `Helios générique` #1740
- L'action `Verser à la GED` n'était pas possible lorsque l'on cochait l'étape dans le formulaire après transmission au
  Tdt sur `Helios générique` #1736
- Lors du paramétrage d'un dossier associé à un connecteur parapheur, s'il n'y a aucun sous type, une exception n'est
  plus levée #1631
- L'API externalData renvoie une erreur si le sous-type du parapheur est invalide #1805
- À la suppression d'un dossier dont le cheminement contient une étape de mailsec avec réponse, les réponses sont
  également supprimées #1728
- Une URL webdav ne finissant pas par un `/` dépose aussi les fichiers dans le répertoire attendu #1603
- Les descriptions des destinataires d'un mailsec peuvent contenir un `@` #1588
- Si envoi en signature FAST sans circuit ou configuration du circuit à la volée, le dossier rentre dans l'état
  `Erreur lors de l'envoi du dossier à la signature` et l'utilisateur peut modifier les champs manquants #1850
- La récupération des factures avec le connecteur FakeCPP ne fonctionnait plus #1715
- Les rattachements sur des unités d'archives de sous-niveau ne fonctionnaient pas avec le SAE Vitam

## [4.0.2] - 2023-05-15

### Ajouts

- Récupération de l'Accusé de réception dans le cas d'annulation de transaction TDT préfecture #639
- Gestion de l'état "RejetSignataireExterne" d'iparapheur V5.0.12 #1776
- Dans les recherches avancées, le champ `Non passé par l'état` est disponible pour tous les types de dossier #1851
- Envoi d'un email de test vers ADMIN_EMAIL dans les paramètres système #1838

### Corrections

- Il n'est plus possible de créer un document par API sur une entité désactivée #1702
- La création d'un rôle nécessite une valeur dans les champs rôle et libellé #1816
- Il n'était pas possible de créer un utilisateur à partir d'une entité #1833
- La variable d'environnement `PASTELL_SITE_BASE` ne nécessite plus de terminer par un / #1830
- Le paramétrage des notifications de l'utilisateur n'est plus soumis au droit `utilisateur:edition` #1834
- Un utilisateur peut ajouter et supprimer ses propres notifications en toutes circonstances et modifier celles dont il
  a les droits #1834
- Les entités dans le Breadcrumb sont affichées par ordre alphabétique #1658
- Il n'était plus possible d'avoir plusieurs adresses emails pour les notifications système #1842
- La génération d'un bordereau de test SEDA ne génère plus une page d'erreur si celui-ci contient un fichier zip #1800
- Lorsque la liste des contacts des groupes hérités dépasse trois contacts, l'excédent est masqué et la liste est
  dépliable #1501
- Lors d'un ajout d'un élément à un flux studio, si l'identifiant a été oublié, l'utilisateur est alerté avant l'envoi
  des données #1316
- Le connecteur LDAP n'utilisait pas les certificats de l'OS en LDAPS #1844
- Permettre l'utilisation d'un certificat et d'une clé différente pour le domaine mail sécurisé #1826

## [4.0.1] - 2023-04-10

### Ajouts

- Variable d'environnement `OPENSSL_CIPHER_STRING_SECURITY_LEVEL` qui permet de définir le niveau de sécurité d'OpenSSL #1782
- Ajout d'un conteneur cacerts permettant d'ajouter des certificats locaux au magasin du conteneur web #1827

### Évolutions

- La partie mails sécurisés doit utiliser une entrée DNS différente de Pastell #1822

### Corrections

- Les actions de connecteurs sont toutes accessibles uniquement avec le droit `connecteur:edition` (au lieu de
  `entite:edition`) #1818
- L'ajout de connecteur est possible avec uniquement `connecteur:edition`
- Il n'était pas possible de créer un flux studio avec plusieurs étapes SAE #1820
- Le curseur se place automatiquement dans les barres de recherche utilisant `select2` #1595

## [4.0.0] - 2023-03-21

***Cette version nécessite une modification de la base de données***
***Cette version nécessite une mise à jour du générateur SEDA en 1.0.0***

### Ajouts

- Permettre d'utiliser des jetons d'authentification pour utiliser l'API #1572
- Connecteur Vitam #1251
- Contrôle sur les identifiants du connecteur Transformation #1426
- Onglet de visualisation des transformations après l'étape #1426
- Choix de l'algorithme de calcul d'empreinte des fichiers pour les connecteurs utilisant le générateur SEDA #1668
- Création d'un connecteur de générateur SEDA 2.2 pour Asalae #1634
- Ajout d'un droit de création d'utilisateurs pour différencier de l'édition #1156
- Ajout de la commande
  `app:module:force-send-ged-and-delete [-i|--includeSubEntities] [--dry-run] [--] [<sourceModule> [<entityId>]]` #1562
- Valeur par défaut disponible (texte, textarea, checkbox et liste déroulante) dans les flux studio #1065
- Archives composites sur le connecteur de génération SEDA Asalae 2.1 #1753
- Ajout du Pack RH #1773

### Évolutions

- Les extensions doivent charger leurs fichiers PHP dans un fichier `autoload.php` à la racine de l'application ou via
  composer avec un fichier `vendor/autoload.php`
- Le champ SIREN n'est plus obligatoire sur la définition d'une entité #1009
- La constante `PASSWORD_MIN_ENTROPY` passe par défaut à 80 suivant les recommandations de l'ANSSI
- Studio: La génération du bordereau et de l'archive est indépendante de l'envoi au SAE grâce à un nouvel état
  intermédiaire : "Paquet d'archive (SIP) généré" #1357
- La bibliothèque de lecture YAML Spyc est remplacée par la bibliothèque Symfony YAML plus performante.
  Le script console `dev:fix-yaml` permet de modifier ce qui était permis (de manière incorrecte) par Spyc #1515
- Possibilité de supprimer ou de désactiver un utilisateur #112
- Ajout du connecteur `help-url` qui permet de définir l'URL d'une page d'aide #1547
- Modification du vocabulaire concernant les transferts au SAE #1552
- Possibilité de revenir en arrière sur les flux studio sur les étapes non réalisées #1539
- Possibilité de retamponner les actes et les annexes (flux studio, actes générique et automatique) #627
- `SAEConnecteur::sendArchive()` devient `SAEConnecteur:sendSIP()`
- Amélioration de la présentation de l'association des connecteurs #1607
- Possibilité d'ajouter un fichier database.json dans les extensions pour ajouter des tables sur la base de données
  Pastell (voir le format sur installation/pastell.json). #1557
- Lors de la création d'un administrateur, le mot de passe est directement généré par Pastell ce qui garantit un mot de
  passe fort
- La base de données par défaut est mariadb version 10.9.3
- Passage du jeu de caractères par défaut de la base de données à utf8mb4 (possibilité de mettre des caractères UTF8
  étendus)
- Actes et Helios automatique: Lorsque le traitement est terminé, il est possible de modifier le document pour cocher la
  case `envoi_sae` et faire l'action "Verser au SAE" (c'était déjà possible via le connecteur de purge) #1627
- Vérification de la force du mot de passe sur les requêtes API de type POST ou PATCH
- Un mot de passe est généré automatiquement pour l'exportation d'un connecteur #1597
- Un mot de passe est généré automatiquement pour l'exportation de la configuration #1705
- La fréquence des connecteurs passe à 10 minutes par défaut #1633
- Possibilité de mettre un filtre sur `is_active` dans la recherche des entités sur l'API #1648
- Possibilité d'activer et de désactiver un compte utilisateur par API #1536
- Possibilité d'activer et de désactiver une entité par API #1624
- Possibilité de modifier un flux studio en paramétrant l'état des dossiers associés en erreur fatale #1007
- Filtre sur les types de fichiers lors de l'upload directement dans le formulaire #1654
- Le dernier message des travaux programmés est visible et leur ID mène vers leur détail #1676
- Les droits `entite:lecture` et `journal:lecture` sont cochés par défaut à la création d'un rôle #1580
- Permettre `generate-sip` en état `erreur-envoie-sae` #1709
- Les champs de type date ne sont plus initialisés par défaut à la date du jour #1692
- Le type de dossier sur le connecteur Glaneur est sélectionnable via une liste déroulante #1698
- Les fichiers de classe n'ont plus l'extension `.class` #1743
- À la création d'une notification, l'utilisateur est redirigé vers sa configuration #1610
- Les éléments texte (multi-ligne) sont disponibles à la sélection de l'objet pour l'envoi à la préfecture dans le studio #1690
- Les ancêtres d'une entité sont indiqués dans les rôles de la liste des utilisateurs et les ancêtres restent visibles
  dans la recherche d'une entité pour l'ajout d'un rôle à un utilisateur #1680
- La possibilité de se connecter via un certificat X509 client est une fonctionnalité activable désactivée par défaut

### Corrections

- Pour voir les utilisateurs d'une entité, le droit `utilisateur:lecture` est désormais nécessaire #1528
- Les accents sont pris en compte à la création d'une entité si une erreur survient à la validation du formulaire #1103
- Il n'est plus possible de créer des entités filles pour une entité désactivée #1708
- Les valeurs "true" ou "false" ne sont plus remplacées par "1" ou "0" sur les champs texte #303
- Quand un document est supprimé ou mis en état erreur fatale, les jobs associés sont supprimés #1723
- À l'édition d'un utilisateur, son mot de passe n'est plus écrasé #1725

### Suppressions

- Suppression des méthodes magiques `__get()` et `__set()` sur la class `ObjectInstancier`, il convient d'utiliser
  respectivement `getInstance()` et `setInstance()`
- Suppression de la directive de configuration `LIBERSIGN_INSTALLER`, Libersign est fourni via un container docker
- Suppression de documentations et de scripts obsolètes concernant les versions de Pastell inférieures à 4.0.0
- Suppression du chargement automatique des fichiers PHP des extensions
- Suppression du endpoint `divers/receive-ocre.php` et des constantes `OCRE_RECEIVE_PASSPHRASE` et `OCRE_INPUT_DIRECTORY`
- Suppression de la constante `NB_ENTITE_BEFORE_COLLAPSE`
- Suppression de l'authentification par certificat au service Chorus Pro #1453
- Suppression de la constante `CONNECTEUR_DROIT`. Il faut maintenant ajouter les droits `connecteur:lecture` et
  `connecteur:edition`afin de gérer les connecteurs et les associations de types de documents #1136
- Suppression de l'authentification `OASIS/OPENID` #1459
- Suppression de LastUpstart `UPSTART_TIME_SEND_WARNING`
- Suppression de `batch/action-automatique.php` et `installation/pastell-upstart.conf` #1461
- Suppression de la classe SSH2 et de la dépendance à l'extension php ssh2
- Suppression des fonctions `GEDConnecteur::{send, sendDonneesFormulaire, createFolder, addDocument, getRootFolder,
  listFolder, getSanitizedFolder, getSanitizedFilename, forceAddDocument, forceCreateFolder}`
- Suppression de la fonction `PastellTestCase::loadExtension`
- Suppression du script `create-default-horodatage.php`
- Suppression des classes `PDFGeneriqueSendGED`, `PDFGeneriqueSAEVerif`, `PDFGeneriqueSAEValidation`,
  `PDFGeneriqueReceptionIParapheur`, `PDFGeneriqueEnvoieIParapheur`, `EnvoieSAEChange`, `IParapheurEnvoie`, `SAEVerif`,
  `TedetisAnnulation`, `TedetisRecupAnnulation`, `TedetisSendReponsePref`, `TedetisVerifReponsePref`,
  `FournisseurCommandeEnvoiGED`, `FournisseurCommandeEnvoiSAE`, `GEDEnvoiDocumentASigner`,
  `IParapheurEnvoieDocumentASigner`,  `IParapheurRecupDocumentASigner`, `HeliosEnvoieSAEChange`, `HeliosGEDEnvoi`,
  `HeliosGeneriqueSAEValidation`,`HeliosGeneriqueSAEVerif`, `IparapheurEnvoieHelios`, `PDFGeneriqueRelance`,
  `TedetisRecup`
- Suppression de la propriété `Controler::lastError`
- La récupération des acquittements du flux pes-marché est standardisée avec les autres flux (modification du nom du
  fichier de l'acquittement)
- Suppression de la constante `MODE_MUTUALISE`. Lors de l'envoi d'un mail sécurisé, `mailsec_from` prend la valeur de
  `PLATEFORME_MAIL`.
  Il faut lancer la commande `app:force-update-field connector mailsec mailsec_reply_to "{% if mailsec_reply_to == '' %}{{mailsec_from}}{% else %}{{mailsec_reply_to}}{% endif %}"`
  pour reporter l'ancien `mailsec_from` à `mailsec_reply_to` (s'il n'est pas déjà renseigné) #1465
- Suppression de la fonction `Controler::exitToIndex`
- Suppression des méthodes magiques `ChoiceActionExecutor::__set`, `Gabarit::__set`
- Suppression des scripts permettant une installation hors d'un environnement Docker.
  En particulier les scripts de création de connecteurs initiaux et de fréquences sont gérés par la séquence
  d'initialisation du conteneur.
- Suppression du modèle `Document`, remplacé par `DocumentSQL`
- Suppression du modèle `Utilisateur`, remplacé par `UtilisateurSQL`
- Suppression du modèle `Entite`, remplacé par `EntiteSQL`
  (suppression du type d'entité "service" et des classes dépréciées AccuserReception, Envoyer)
- Suppression des fonctions :
  - `SAEConnecteur::getAcuseReception`
  - `SAEConnecteur::getReply`
  - `SAEConnecteur::getLastErrorCode`
  - `SAEConnecteur::generateArchive`
  - `SAEConnecteur::getTransferId`
  - `SAEConnecteur::getURL`
  - `SAEConnecteur::getErrorString`
- Suppression de `TdtConnecteur::postHelios()`, remplacé par `TdtConnecteur::sendHelios()`
- Suppression de la méthode magique `Controler::__get`
- Suppression de `TdtConnecteur::postActes()`, remplacé par `TdtConnecteur::sendActes()`
- Suppression de `SignatureConnecteur::sendDocument()` et `SignatureConnecteur::sendHeliosDocument()`, remplacés par
  `SignatureConnecteur::sendDossier()`
- Suppression de la classe d'action `FournisseurCommandeEnvoieIparapheur`
- L'envoi au iparapheur du flux Commande générique est standardisé avec les autres flux
- Suppression de la plupart des scripts dans `batch/`, `installation/` et `script/`. Ceux qui restent ne devraient plus
  être utilisés car ils doivent être remplacés par un script console
- La méthode `SEDAConnecteur::getBordereau()` prend la signature de `SEDAConnecteur::getBordereauNG()` qui est supprimée
- Suppression de `DAEMON_USER`, `DAEMON_LOG_FILE`, `PID_FILE`
- Suppression de la fonction `util.php::mail_wrapper()`, utiliser `symfony/mailer` à la place
- Suppression du fichier de sous-type qui ne servait plus dans le connecteur i-Parapheur #1505
- Suppression de `lib/ZenMail`, utiliser `symfony/mailer` à la place
- Suppression de `SMTP_SERVER`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD`, utiliser `MAILER_DSN` à la place.
  Voir https://symfony.com/doc/current/mailer.html#using-built-in-transports
- Suppression du service versant dans le connecteur asalae #1504
- Suppression du certificat utilisateur sur le connecteur i-Parapheur ; Suppression du connecteur global i-Parapheur #1476
- Suppression de `AIDE_URL` remplacé par le connecteur `help-url`
- Suppression de `Visionneuse.php`, les visionneuses doivent désormais implémenter l'interface `Viewer`
  - `XMLVisionneuse` devient `Pastell\Viewer\XmlViewer`
  - `TypologieActesVisionneuse` devient `Pastell\Viewer\TypologyActesViewer`
  - `RawVisionneuse` devient `Pastell\Viewer\RawViewer`
  - `ReponsePrefectureLinkVisionneuse` devient `Pastell\Viewer\ReponsePrefectureLinkViewer`
  - `GedIdDocumentsVisionneuse` devient `Pastell\Viewer\GedIdDocumentsViewer`
- Suppression de la fonction `SEDAConnecteur::getInfoARActes()`
- Suppression du script `script/plateform-update/database-update.php`, remplacé par un script console `app:database:update`
- Suppression du script `installation/filedbupdate.php`, remplacé par un script console `dev:database:update-definition`
- Suppression de la constante `DATABASE_FILE`
- Suppression de la possibilité de mettre la règle `role_id_e: no-role` sur les connecteurs. Il faut remplacer par la
  règle `automatique: true` pour obtenir le même comportement
- Suppression des éléments relatifs au centre de gestion sur la version standard. Il est possible de les remettre avec
  la feature flag CDGFeature.
- Suppression de l'URL dans l'onglet de retour du SAE
- Suppression du support MySQL. La seule base supportée est MariaDB.
- Suppression de la création d'une entité par API via PATCH avec le paramètre `create` et suppression du test
  `testCreateWithEditAction()`
- Suppression de la classe `UtilisateurCreator`, remplacée par `UserCreationService`
- Suppression de la constante `AUTHENTICATION_WITH_CLIENT_CERTIFICATE` remplacée par la constante
  `TOGGLE_CertificateAuthentication`

### Dépréciations

- Le support de la version 0.2 du SEDA est déprécié.

### Limitations

- Les dates sont enregistrées en heure locale (`TIMEZONE`), de fait, il n'est pas possible de changer de fuseau horaire
  après une installation initiale
- Le connecteur *Récupération dossiers iparapheur* ne fonctionne qu'avec la version 5.0.7 d'iparapheur.

## [3.1.19] - 2023-02-06

***Cette version nécessite une modification de la base de données***

### Ajouts

- CPP: Ajout d'un contrôle sur le token PISTE en cas de retour vide #1682
- Prise en compte des constantes `HTTP_PROXY_URL` et `NO_PROXY` pour le connecteur `depot-cmis` #1671

### Corrections

- Correction du contrôle lors de la création d'un type de dossier #1675
- Il n'était pas possible de télécharger tous les fichiers d'une réponse mail #1703
- Il y a eu une régression lors de la correction en 3.1.9 #1365, on perdait les informations du mail sécurisé en passage
  en `non-recu` #1646
- OIDC : Le `client_id` n'est plus envoyé dans le body lors de l'utilisation de l'authentification basic #1741

## [3.1.18] - 2022-11-21

### Corrections

- Authentification OpenID Connect: L'URL de redirection après connexion est désormais
  fixe : https://pastell.tld/Connexion/oidc #1653

## [3.1.17] - 2022-09-12

### Ajouts

- CPP: Permettre de choisir les factures à récupérer et synchroniser selon leur état "Téléchargé" sur Chorus #1438

### Évolutions

- Le composant PES viewer passe en version 1.5.1 et les PJ sont enregistrées dans le répertoire `/data/pesPJ` #1551

### Corrections

- Le glaneur pouvait se verrouiller et bloquer sur le même fichier lorsque le fichier n'est pas valide #1568

## [3.1.16] - 2022-07-18

***Cette version nécessite une mise à jour du générateur SEDA en 0.8.3***

### Ajouts

- Générateur SEDA: ajout des balises OriginatingAgencyArchiveIdentifier et TransferringAgencyArchiveIdentifier #1463
- Ajout des flux "Actes publication" `ls-actes-publication` et "Document PDF" `ls-document-pdf` #1517

### Évolutions

- Permettre de définir les fréquences en secondes #1553

### Corrections

- Il manquait la récupération de l'identifiant de l'archive sur le SAE dans le cas du SEDA 2.1 #1518
- Il manquait le connecteur CPP pour les fréquences par défaut #1540
- Refactoring de `ConnecteurFactory::getManquant()` #1485

## [3.1.15] - 2022-06-13

***Cette version nécessite une modification de la base de données***

### Ajouts

- Ajout de la date de réponse à un Mail sécurisé #1535
- Ajout de la taille totale dans le connecteur de statistiques #1534

### Corrections

- Correction du workflow du flux `facture-cpp` en mode automatique #1502
- Il n'y avait plus d'accès au fichier réponse d'un mail sécurisé sans les droits NOM_DU_FLUX-reponse,
  c'est rétabli avec les droits NOM_DU_FLUX #1486
- Généralisation de la correction "Il n'est plus possible pour un destinataire de visualiser un mail sécurisé si
  celui-ci est passé dans l'état "Non reçu" #1365

## [3.1.14] - 2022-05-16

### Évolutions

- L'entropie minimum du mot de passe (`PASSWORD_MIN_ENTROPY`) est fixée à 80 par défaut #1499
- Connecteur S2low, Récupérer les réponses de la préfecture:
  Si un document acte avec `acte_unique_id` correspondant à la réponse de la préfecture `unique_id` est présent sur
  Pastell et que le connecteur s2low est associé au flux de cet acte d'origine alors le document `actes-reponse-prefecture`
  est créé sur la même entité que cet acte (Sinon, c'est sur l'entité du connecteur S2low) #1513

### Corrections

- Il manquait des cas d'erreur pour la mise en état `create-statut-facture-cpp-error` du flux `statut-facture-cpp` #1506

## [3.1.13] - 2022-04-19

### Évolutions

- Pack Chorus Pro: Prise en compte du nouveau schéma de données `CPPFacturePivot_V2_02.xsd` #1494
- Le glaneur permet l'extraction des données d'un PES avec le flux Hélios automatique en appelant l'action importation #711
- Il faut lancer la commande `app:module:helios-add-extraction-pes-aller` suivie de `helios-automatique` ou
  `helios-generique` pour extraire les informations des `fichier_pes` (dans le cas où elles seraient manquantes) #1484

### Corrections

- Actes générique/automatique : Si l'étape de signature est faite avec un connecteur parapheur fast,
  le document envoyé n'est pas celui signé mais celui d'origine #1482
- l'API POST `/entite/:id_e/flux/:flux/connecteur/:id_ce?type=:type` renvoyait un int depuis la version 3.1.9.
  C'est maintenant rétabli avec un string #1479
- Il manquait le contrôle de la force de mot de passe pour la page "Mot de passe oublié" #1478

## [3.1.12] - 2022-02-16

***Cette version nécessite une mise à jour du générateur SEDA en 0.8.2***

### Évolutions

- Mise à jour des dépendances. Twig security release v3.3.8

### Corrections

- Une action synchrone sur un dossier peut faire planter une action automatique #1468

## [3.1.11] - 2022-02-14

***Cette version nécessite une mise à jour du générateur SEDA en 0.8.1***

### Ajouts

- Commande `app:module:actes-add-type-piece-fichier` permettant de construire `type_piece_fichier` avec `type_acte` et
  `type_pj` #1174
- Un indicateur permet de visualiser la force des mots de passe saisis lorsqu'on essaye de modifier le sien. #1421
- Possibilité de fixer une entropie de mot de passe minimum au niveau de la plateforme `PASSWORD_MIN_ENTROPY`.
  Celle-ci est à 0 par défaut pour assurer la compatibilité. #1421
- Ajout du paramètre `periodeDateHeureEtatCourantAu` pour la récupération des factures Chorus (Factures ayant changé de
  statut avant les X derniers jours, jusqu'à aujourd'hui si non renseigné) #1444

### Évolutions

- L'accusé de réception technique devient facultatif pour l'envoi au SAE sur les flux `actes-generique` et
  `actes-automatique` #1435
- Le nombre de connexions échouées par minute est limité à 5 tentatives infructueuses #1423
- Les flux GFC ne font plus partie du pack GFC et sont directement accessibles dans l'interface #1446
- L'appel pour le test de connectivité Chorus se fait maintenant par `transverses/v1/recuperer/tauxtva` #1211

### Corrections

- Les rejets parapheur à l'étape mail sécurisé parapheur n'étaient pas pris en compte #1227
- Amélioration de l'affichage des erreurs des templates twig #1434
- Complexification du token servant au changement de mot de passe lors d'un oubli de celui-ci #1441
- Utilisation de la version 0.8.1 du générateur SEDA afin de supprimer la balise Agency des bordereaux SEDA 2.1 (qui
  n'existe pas pour asalae) #1450
- La directive `NO_PROXY` n'était pas prise en compte lors de l'initialisation des requêtes SOAP, entraînant un
  dysfonctionnement dans certains cas. #1454
- L'API v2 pouvait renvoyer une erreur si l'identifiant du dossier terminait par `php` #1460

## [3.1.10] - 2022-01-10

### Ajouts

- Commande `app:connector:delete-by-type` permettant de supprimer tous les connecteurs d'un type #1432

### Corrections

- L'utilisation d'un groupe global lors de l'envoi d'un mail sécurisé était considérée comme invalide #1133
- la reprise d'historique d'actes antérieurs à la réforme actes2 provoquait une erreur si le flux `actes-automatique`
  n'était pas associé à un connecteur bouchon TdT #1290

### Dépréciations

- script `installation/force-delete-connecteur.php` au profit de la commande `app:connector:delete-by-type` #1432

## [3.1.9] - 2021-12-13

***Cette version nécessite une modification de la base de données***
***Cette version nécessite une mise à jour du générateur SEDA***

### Ajouts

- Ajouts pour permettre les fonctionnalités optionnelles (feature flags)
- États pour les connecteurs (~ journalisation de la modification et association/dissociation de connecteur) #1346
- Ajout du pack GFC #1427

### Évolutions

- Possibilité d'ajouter des méta-données des entités, utilisateurs et dossiers dans le connecteur de transformation #1397

### Corrections

- Il n'est plus possible pour un destinataire de visualiser un mail sécurisé si celui-ci est passé dans l'état "Non reçu"
  (uniquement sur les étapes "mail sécurisé" des flux studios) #1365
- Utilisation de la version 0.7.1 du générateur SEDA afin de positionner correctement les méta-données de gestion du
  SEDA 2.1 #1389
- Les expressions twig renvoyant vide sur les AppraisalRules et AccessRestrictionRule du connecteur générateur SEDA
  provoquaient une erreur #1410
- Il manquait la métadonnée `has_signature` sur les flux actes et hélios après récupération d'une signature via le
  parapheur Fast #1418
- Le token permettant la modification de son mot de passe via son email expire au bout de 30 minutes #1422

## [3.1.8] - 2021-11-08

***Cette version nécessite une modification de la base de données***

### Ajouts

- Ajout des états pour les connecteurs (~ journalisation de la création de connecteur) #1346
- Ajout du Pack urbanisme #1405

### Évolutions

- cloudooo devient un service docker
- il est à nouveau permis de créer des actes avec un numéro d'acte à un seul caractère #1386
- Possibilité pour le bouchon SAE de générer une erreur lors de la récupération de l'ACK #1359
- Il est possible de déposer en GED en utilisant l'identifiant du document Pastell comme nom de répertoire #1388
- Il est possible de configurer le connecteur Fast parapheur pour ne pas supprimer le dossier sur le parapheur après un
  refus #1390
- Simplification de l'utilisation du docker pes-viewer et mise à jour de celui-ci #1371 #1373
- ajout de la commande `app:studio:make-module`

### Corrections

- La classification issue du connecteur Fast TdT était encodée en UTF8 #1381
- Fast Parapheur: Le répertoire temporaire n'était pas supprimé correctement lors de l'utilisation du circuit à la volée
  avec des annexes #1394
- Le message d'aide de saisie du nom d'une entité était incorrect (128 caractères maximum au lieu de 60) #1378
- Correction d'erreur 500 sur le connecteur LDAP en cas de mauvaise configuration #1380
- Le répertoire temporaire n'était pas nettoyé lors d'une erreur lors de la génération d'une archive #1358
- Le dossier ne passait pas en état `erreur-envoie-sae` lors d'une erreur pendant l'envoi sur Asalae #1355
- Les fichiers ZIP ne permettaient pas la génération correcte de bordereau SEDA en version 2.1 #1395
- Il n'était pas possible de mettre la typologie par API, glaneur ou connecteur de transformation sur un flux studio #1407

### Suppressions

- Suppression de la configuration de l'url du connecteur pes-viewer

## [3.1.7] - 2021-10-11

### Ajouts

- Ajout d'un connecteur de purge globale uniquement pour la suppression en masse de vieux documents

### Évolutions

- Possibilité de générer plusieurs mots-clés sur une seule ligne avec Twig #1360

### Corrections

- si le système de fichier `/var/www` est configuré à `noexec`, il n'était pas possible d'installer l'horodateur #1361
- la récupération de Libersign ne passait pas par le proxy #1361
- le bouton créer n'apparaissait pas pour les utilisateurs sans droit sur l'entité racine #1372

## [3.1.6] - 2021-09-06

***Cette version nécessite une modification de la base de données***
***Cette version nécessite la version 0.6.0 du générateur SEDA***

### Ajouts

- Un connecteur global de statistiques pour déterminer le nombre de dossiers créés sur une période ainsi que l'espace
  utilisé #1342
- Commande `app:module:copy-associations`: Permet de copier les associations d'un flux vers un autre
- Commande `app:connector:replace-ged-ssh-with-depot-sftp`: Permet de remplacer les connecteurs `ged-ssh` par des
  connecteurs `depot-sftp`
- Ajout d'un connecteur global générateur SEDA afin de ne positionner l'URL de l'outil qu'une seule fois #1320
- Ajout du `ServiceLevel` (Niveau de service demandé) dans les bordereaux de transfert du générateur SEDA #1344
- Colonne qui récapitule le nombre de mails sécurisés envoyés, lus et répondus sur la liste des flux "Mail sécurisés" et
  "Mail sécurisés avec réponse" #1345
- Ajout des états pour type de dossier #1246

### Évolutions

- Possibilité de mettre une liste de content-type sur les éléments de type file dans la définition d'un formulaire d'un flux
- Possibilité d'ajouter un contrôle sur le type de fichier sur les formulaires des flux studio #1235

### Corrections

- Correction du script `installation/update-all-connecteur-field-value.php` qui n'était pas opérationnel #1026
- Précisions dans le formulaire des données du générateur SEDA (sort final => DUA) #1300
- Ajout de commentaire dans le formulaire des données du générateur SEDA (correspondance SEDA) #1303
- la directive content-type n'était prise en compte que pour le premier fichier des éléments de type file dans la
  définition d'un formulaire d'un flux
- Aller sur la liste des dossiers d'un flux sur l'entité racine générait une requête en base de données inutile #1347

## [3.1.5] - 2021-08-04

***Cette version nécessite une modification de la base de données***

### Ajouts

- Les fonctions abstraites `SAEConnecteur::getAck` et `SAEConnecteur::getAtr` sur la classe abstraite `SAEConnecteur`

### Évolutions

- Permettre la taille de l'identifiant d'un type de dossier studio à 32 caractères suivis de `-destinataire` ou
  `-reponse` #1331
- Connecteur générateur SEDA : ajout de la fonction xpath_array permettant de récupérer des listes issues des
  expressions xpath #1315
- Ajout du filtre ls_unique permettant de dédoublonner les tableaux sortant de commande xpath_array dans les expressions
  twig #1335

### Corrections

- Connecteur générateur SEDA : Les propriétés spécifiques de l'unité d'archivage utilisée dans le cadre d'un ZIP ne
  permettaient pas une utilisation complète des expressions XPATH #1340
- Les versements en SEDA 2.1 n'étaient pas fonctionnels sur la récupération des ACK et des ATR #1334
- Suppression du double encodage des caractères (apostrophe notamment) lors de l'utilisation du connecteur générateur
  SEDA #1323
- Les caractères spéciaux sur un champ de type "liste déroulante" tronquent la valeur #1333

### Suppressions

- Le service versant est devenu inutile sur le connecteur as@lae (Pastell utilise directement le bordereau de transfert
  pour le retrouver) #468

## [3.1.4] - 2021-07-05

### Évolutions

- Connecteur generateur-seda: ajout du choix "Ne pas inclure le MimeType lors de la création du bordereau" pour les
  fichiers (nécessite générateur SEDA v>0.5.0) #1305
- Le test de connexion du connecteur generateur-seda retourne la version (nécessite générateur SEDA v>0.4.0) #1311
- Connecteur de bouchon signature :
  - Ajout d'un type "Custom" pour lequel la liste des sous types est personnalisable
  - Si une signature ou un bordereau est déposé par API avant l'exécution de l'action, les fichiers ne seront pas écrasés

### Corrections

- Le breadcrumb pouvait faire planter le navigateur s'il y avait trop d'entités #1321
- Correction d'un appel déprécié dans FluxDataSedaHelios #1308
- Connecteur de transformation #1318:
  - N'exécuter que les onchange des champs modifiés
  - Passage en état `transformation-error` si le dossier est invalidé par la transformation
- Fast TdT : Permettre la récupération d'un acquittement PES lorsque le dernier état est "Classé" ou "Archivé" #1325
- Fast Parapheur : Permettre la récupération de la signature lorsque le dernier état est "Signé" ou "Archivé" #1325
- Fast parapheur : L'état "Visa désapprouvé" n'était pas considéré comme un état rejeté #1327
- Le connecteur cloudooo n'était plus fonctionnel suite à un bug dans une bibliothèque externe #1332

## [3.1.3] - 2021-06-07

### Ajouts

- Ajout de la constante `NO_PROXY` permettant d'exclure les appels à certains hôtes quand un proxy est utilisé via
  `PROXY_HTTP_URL` #1287
- Ajout du test de connexion du connecteur generateur-seda (nécessite générateur SEDA v>0.3.1) #1293
- Visualisation de l'empreinte sha256 des types de dossiers et des connecteurs #1292

### Corrections

- Mail sécurisé #1260:
  - Lors de l'envoi, `mailsec_from` prend la valeur de `PLATEFORME_MAIL` en mode saas/mutualisé (`MODE_MUTUALISE` à true
    dans le settings, visible dans le test du système)
  - ajout de `mailsec_reply_to` (lors de l'envoi, prend la valeur de l'émetteur si non renseigné)
- Vérification que les PES Acquit sont bien formés sur le connecteur s2low #1248
- Le script de mise à jour de la base de données échoue si le fichier de définition de la base n'existe pas #690
- Lors du test d'envoi de mail dans le test du système, la redirection était sur une mauvaise page #1289
- Possibilité d'utiliser des espaces de noms dans les expressions XPath (exemple:
  `{{ xpath('aractes', '/actes:ARActe/@actes:DateReception') }}`) #1288

## [3.1.2] - 2021-05-03

### Corrections

- les annexes des actes n'étaient pas envoyées dans le bon ordre à s2low lorsqu'il y avait plusieurs fichiers avec le
  même nom #1271
- Ajout d'un test lors du retour des annexes tamponnées sur s2low pour vérifier qu'elles sont dans le bon ordre #1242
- Lorsqu'un utilisateur n'avait pas de droit `entite:lecture`, il pouvait récupérer la liste des entités de premier
  niveau #1272
- La récupération du multi-document i-Parapheur était incomplète s'il n'y avait qu'un document supplémentaire #1273
- Ajout d'un commentaire sur les champs `to`, `cc` et `bcc` des types de dossier contenant du mail sécurisé (`mailsec`,
  `mailsec-bidir` et studio) #1219
- Les mails n'étaient pas toujours reçus si le nom du destinataire était accentué #1274
- La récupération de la signature d'un document venant du connecteur Fast Parapheur entraînait une erreur #1275
- Les connecteurs dépréciés `parametrage-flux-doc` et `parametrage-flux-pdf-generique` sont supprimés du cœur Pastell #1023
  - (Si ces connecteurs étaient associés à des types de dossier et qu'ils apparaissent comme manquants, les commandes
    `/installation/force-delete-connecteur.php parametrage-flux-doc` et
    `/installation/force-delete-connecteur.php parametrage-flux-pdf-generique` permettent de les supprimer)
- Afficher la visionneuse avec le droit de lecture #1261
- Sur le générateur SEDA, il n'était pas possible de mettre des virgules sur les mots-clés (rendant entre autres
  impossible l'utilisation de XPath sur les mots-clés) #1267
- Modification de la taille des champs sur les formulaires de document et de connecteur, ainsi que sur les spécificités
  des connecteurs de transformation et génération SEDA #1230
- Correction du script de vidange du journal (`vider-journal-to-historique.php`) pour que celui-ci n'échoue plus en cas
  d'arrêt brutal de la base de données. #1134

## [3.1.1] - 2021-04-06

### Évolutions

- Le libellé de l'état `document-transmis-tdt` pour les actes est désormais "En attente du certificat RGS**" #1226
- Passage en état `send-signature-error` s'il y a une erreur lors de l'envoi d'un dossier au parapheur FAST (flux studio
  et actes/helios) #967
- Ajout d'un bouton dans le test du système permettant de vider le cache Redis #1257
- Ajout des informations facultatives lors de l'utilisation du circuit à la volée pour signature avec le connecteur
  `fast-parapheur` #1259
- Connecteur i-Parapheur: Ajout du choix "Appliquer le multi-document". Si le sous-type i-Parapheur le permet (Signature
  multi-document, 6 par défaut), alors les autres documents envoyés seront des multi-documents signés #1032
  - Implémenté pour les types de dossier studio, `document-a-signer`, `pdf-generique`, `facture-cpp`, `piece-marche`

### Corrections

- Type de dossier `mailsec` et `mailsec-bidir`: La suppression est maintenant possible en état `reception` ou `non-recu` #1141
- Permettre d'utiliser l'étape transformation avec le glaneur #1253
- Générateur SEDA : c'est bien le nom de l'unité d'archivage qu'il est possible de configurer directement dans la liste
  des unités d'archivage #1254
- Générateur SEDA : Ajout de la description dans les unités d'archivage (nécessite générateur SEDA v>0.3.0)
- Ordre des onglets dans `pdf-generique` : L'onglet `signature` vient après l'onglet `parapheur` et non à la fin #1217
- L'utilisation de deux transformations dans un type de dossier studio provoquait un warning #1262
- Lors d'une transformation, le titre n'était pas mis à jour s'il était modifié par la transformation #1263
- Toutes les erreurs du PES acquit n'étaient pas affichées dans la visionneuse #873

## [3.1.0] - 2021-03-01

***Cette version nécessite de supprimer pastell-marche et pastell-chorus-pro de la liste des extensions (le cas échéant,
activer les packs dans le settings)***

### Évolutions

- Intégration du pack_marche (pastell-marche 3.0.2) #1056
- Intégration du pack_chorus_pro (pastell-chorus-pro 3.1.3) #1169
- Ajout d'une étape studio de transformation (création de meta-données ou de fichiers supplémentaires)
- Ajout d'un connecteur de transformation générique, permettant d'utiliser du Twig, du XPath, du jsonpath ainsi que du
  parcours CSV pour créer de nouvelles métadonnées #994
- Changement de licence vers AGPL v3 #1132
- Utilisation du nouveau logo et favicon pastell #1077
- Permettre le changement d'entité de même niveau sans repasser par l'entité racine #1072
- Les exports de connecteurs sont désormais sécurisés par un mot de passe #310
- Possibilité de s'abonner à la notification des réponses sur les flux construits autour du mail sécurisé.
- Possibilité de corriger les problèmes d'encodage des caractères sur la génération SEDA dans les fichiers d'archive via
  une expression régulière sur le connecteur SEDA NG #720
- Pose d'un verrou sur l'exécution des actions des connecteurs et des documents #676
- Ajout du connecteur Générateur SEDA (utilisation de twig dans le bordereau, version 1.0 et 2.1 du SEDA) #946
- Les liens des champs textarea sont désormais cliquables #1202
- Il est possible de cocher une étape d'un flux studio par défaut sans pour autant la rendre obligatoire #1201
- Permettre de donner un libellé aux étapes des flux studios #1170
- L'API de récupération du détail d'un document permet de récupérer les informations sur les mails sécurisés envoyés
  ainsi que les réponses dans le cadre du mail sécurisé bi-directionnel #1223
- Ajout de la commande `bin/console app:system:healthcheck` qui permet de récupérer le test du système #1244

### Corrections

- Il pouvait y avoir une erreur lors de la génération d'une archive avec plusieurs milliers de fichiers #1225
- Le dernier message du parapheur ne s'affiche pas lorsqu'il y a plusieurs étapes de signature #1231
- La génération d'un bordereau SEDA avec la commande `extract_zip` ne purgeait pas correctement la copie temporaire des
  documents #1236
- Le total des fichiers "Acte" et "Autre document attaché " `actes-generique` et `actes-automatique` est maintenant de
  157286400 octets (150 * 1024 * 1024) #1240

## [3.0.13] - 2021-02-01

### Corrections

- Affichage de certaines erreurs du connecteur fast-parapheur
- Lors du passage en version 3 le DossierID n'était pas retrouvé sur le i-parapheur pour `document-a-signer` #1208
- fast-parapheur: L'utilisation du circuit à la volée n'était plus possible à cause d'un changement de spécification #1212
- Renommer un id de type de dossier ne fonctionnait pas #1175
- default peut prendre la valeur "empty" pour spécifier de ne pas renseigner une date (sinon now par défaut) #1152
- ajout de la classe SignatureRemord (pas encore implémenté pour les types de dossiers) #1218
- Suppression de la redirection des appels API en passant par CAS #1171

## [3.0.12] - 2020-12-07

### Évolutions

- Mise à jour des fréquences par défaut à l'installation #1164

### Corrections

- La vérification des tables crashées était trop gourmande en ressources et a donc été corrigée #1163
- Lors de certains appels API, les permissions `entite:xxx` étaient encore vérifiées alors que la constante
  `CONNECTEUR_DROIT` était renseignée #1139
- Suppression de la vérification de la typologie dans le cas où il n'y a pas de TDT quand on fait l'acte (générique,
  automatique et studio) (appel API uniquement) #1150

## [3.0.11] - 2020-11-02

### Ajouts

- Ajout de la vérification des tables marquées comme crashées dans la page de vérification du système

### Corrections

- Le dernier état d'un document pouvait être incorrect à cause d'un problème de date #1105

## [3.0.10] - 2020-10-05

### Ajouts

- La commande `bin/console app:truncate-journal-historique` permet de supprimer le contenu de la table
  `journal_historique` #1130

### Corrections

- Ajout des vérifications sur la sécurité des cookies dans les tests de l'environnement système #1137
- Helios automatique: Lorsque le traitement est terminé, il est possible d'utiliser le connecteur de purge pour cocher
  la case envoi_sae et programmer l'action "Verser au SAE" #1140

## [3.0.9] - 2020-09-07

### Évolutions

- Permettre l'utilisation d'un proxy authentifié sur la constante `HTTP_PROXY_URL` #1107

### Corrections

- Erreur lors de la création d'un flux studio quand le titre est positionné sur un fichier #1096

## [3.0.8] - 2020-08-03

### Corrections

- Studio : Les dossiers en état "Signature refusée" ou "Archive rejetée par le SAE" ne pouvaient pas être supprimés #1115
- Conservation de l'url de redirection lors de l'authentification OIDC #1116

## [3.0.7] - 2020-07-06

### Ajouts

- Possibilité (limitée) d'envoyer des bordereaux SEDA 2.1

### Évolutions

- Le caractère `-` des noms de fichier n'est plus remplacé par `_` lors de l'envoi d'un PES au tdt #1111

### Corrections

- L'étape de "Vérification du statut de la transaction" n'était pas automatisée suite au retour sur Pastell après envoi
  de la transaction par rebond sur s2low (mode "Utiliser l'authentification par certificat sur S2low pour la
  télétransmission") #1109
- Chaque action sur un document pouvait verrouiller le job si une action automatique était en cours #1110

## [3.0.6] - 2020-06-01

### Ajouts

- Journalisation des modifications des types de dossier studio (Refactoring des services TypeDossier) #1006
- Il manquait les commentaires des valeurs par défaut du connecteur `pdf-relance` #1029

### Corrections

- Il n'était pas possible de supprimer un `pdf-generique` sur l'état terminé #1092
- Correction des libellés Pastell sur l'envoi TDT via S2low et passage en état `return-teletransmission-tdt` #1091
- Le glaneur ne passait pas par le onChange de l'action de modification #1093
- Studio: contrôle sur le nom de l'onglet principal #1039
- Il était possible d'importer un type de dossier studio avec un id_type_dossier pastell existant #1069
- La typologie n'était pas supprimée lors d'un changement de nature sur les actes studio et `actes-automatique` #1097
- La relance de Mail sécurisé sur les types de dossier studio se faisait toutes les minutes #1099
- L'onglet de signature n'était pas affiché si aucun connecteur n'était associé (studio) #1024
- Génération bordereau SEDA: par défaut renseigner la valeur (et non la clé) des champs select #1086

## [3.0.5] - 2020-05-04

### Ajouts

- Ajout de la commande `bin/console app:create-pes-viewer-connecteur` permettant de créer automatiquement un connecteur
  PES Viewer #1058
- Nouvelle URL (`/Connexion/sessionLogout`) pour déconnecter uniquement la session utilisateur (SSO) #1060
- Ajout du script `installation/force-delete-job.php` permettant de supprimer tous les jobs d'un même flux

### Évolutions

- Possibilité de lister et d'exporter l'ensemble des connecteurs manquants #1018

### Corrections

- Libersign ne fonctionnait pas correctement avec les certificats présentant un accent dans leur CN.
- Les flux `helios-generique` et `helios-automatique` partaient en état `acquiter-tdt` au lieu de `info-tdt`
- la modification via api de `envoi_signature` ne permettait pas de sélectionner libersign ou fast pour l'envoi en
  signature (`helios-generique` et `helios-automatique`)

## [3.0.4] - 2020-04-06

### Ajouts

- Ajout de la constante `CONNECTEUR_DROIT` (par défaut non activé) qui permet d'ajouter les droits `connecteur:lecture`
  et `connecteur:edition` à ajouter dans les rôles afin de gérer les connecteurs et les associations de types de
  documents. #1055

### Évolutions

- Connecteur de dépôt : permettre de renommer les fichiers via l'utilisation de méta-données du flux #1037
- Ajout de la constante de configuration `HTTP_PROXY_URL` permettant l'utilisation d'un proxy pour entre autres les
  connecteurs S2LOW et i-Parapheur #1004

### Corrections

- Le filtre du connecteur LDAP ne fonctionnait plus s'il était entouré de parenthèses #1034
- L'utilisateur n'était pas correctement enregistré dans le journal lors de certains appels API #1014
- Correction d'un dysfonctionnement de la mise à jour des certificats dans les connecteurs globaux si plus de 1000
  connecteurs #1025
- On pouvait envoyer plusieurs fichiers sur un champ non-multiple via API #738
- Certains fichiers étaient modifiables (à tort) via l'API #740
- La fonction `modif-document.php` (api v1) ne permettait plus de modifier un fichier #438
- Supprimer une entité ou un utilisateur par API génère désormais une entrée dans le journal des événements #972
- Les entrées du journal des événements génèrent désormais une ligne de log de niveau info
- Ajout de logrotate dans le docker #745
- Lors de l'envoi d'un mail sécurisé, on vérifie que la liste des mails destinataire n'est pas vide (possible avec un
  groupe vide par exemple) #911
- Les fréquences mises lors de l'installation ne correspondaient pas aux recommandations #820
- Si l'on avait un rôle sur l'entité racine et une entité fille, la liste des collectivités ne s'affichait pas
  correctement dans l'administration #826
- Certains mails (démon, glaneur) dont le sujet était accentué ne respectaient pas la RFC 1342 (impactant un nombre
  limité de serveurs SMTP) #784

## [3.0.3] - 2020-03-02

### Corrections

- Les bordereaux SEDA en version 0.2 ne pouvaient plus être acceptés par Pastell #1030

## [3.0.2] - 2020-02-06

### Ajouts

- Le champ `verrou` dans le connecteur de purge qui permet de lancer les jobs créés avec un verrou spécifique
  (à la deuxième tentative le job prend le paramétrage des fréquences) #973
- Ajout d'un connecteur global PES Viewer et utilisation de celui-ci dans les flux helios studio #1013

### Évolutions

- SignatureRecuperation : récupérer les iparapheur_metadata_sortie #971
- Actes automatique : Lorsque le traitement est terminé il est possible d'utiliser le connecteur de purge pour cocher la
  case `envoi_sae` et programmer l'action "Verser au SAE" #701
- `fast-parapheur` : Il est possible d'uploader un fichier JSON pour créer un circuit à la volée pour les
  types de dossier compatibles #986
- studio : Permettre d'envoyer la valeur du choix dans une liste déroulante #974
- studio : Possibilité de modifier les types de dossier si tous les dossiers sont dans l'état terminé ou bien erreur
  fatale #985
- Le nom des fichiers téléchargés n'était pas encodé correctement #1015
- studio : Possibilité d'ajouter un droit spécifique pour la télétransmission des actes en préfecture #1012
- Connecteur OIDC: nouveau champ permettant l'utilisation d'un proxy #1021

### Corrections

- Les actions automatiques des documents sont verrouillées s’il n'y a pas de connecteur associé #947
- studio : Le premier élément d'une liste n'était pas pris en compte #951
- La création des `actes-preversement-seda` via un glaneur bloquait lors de la génération des dossiers
  `actes-automatique` #981
- Il n'était pas possible de charger plusieurs images dans la configuration du mail sécurisé #976
- Recherche avancée : Il n'y avait que les types de dossier génériques qui apparaissaient #983
- Quand une étape Tdt actes et une étape signature étaient obligatoires dans un type de dossier studio,
  l'onglet du parapheur n'apparaissait jamais #977
- L'identifiant du bordereau de signature passe de `bordereau` à `bordereau_signature` pour tous les types de dossier
  studio, le champ faisait doublon avec le bordereau d'acquittement #987
- studio : Les actes ne pouvaient pas être annulés #988
- La page de changement de mot de passe (avant connexion) n'était pas chartée #1002
- Les dossiers rejetés dans le i-Parapheur sur un cachet serveur n'étaient pas correctement traités #1003
- Le bouchon SAE ne permettait pas le rejet correct d'un transfert #996
- Envoi d'une notification sur l'action à déclencher en cas d'import réussi ou en cas d'échec après l'importation d'un
  document par le glaneur SFTP #998
- Erreur lors de la création d'une entité avec un siren de 9 caractères non numériques #1005
- Studio : Possibilité de surcharger un champ créé par une étape par un champ du formulaire principal (cela conduisait
  à un comportement indéfini) #1010
- Correction du lien dans le mail émis suite à l'arrêt du démon. #1019
- L'état `send-tdt-erreur` d'une étape du studio bloquait le document

## [3.0.1] - 2019-11-18

### Ajouts

- Intégration de l'extension `pastell-docapost-fast` dans le cœur #945
- Dépendance à l'extension PHP XSLT (pour des développements futurs)
- Ajout d'une expression régulière pour valider le format d'un champ texte dans le studio #949
- Possibilité de se connecter à une instance sentry #888

### Évolutions

- Glaneur SFTP: Ajout d'une case à cocher "Déclencher l'action d'import réussie même si le dossier n'est pas valide" #950
- Harmonisation de la base de code, passage en [PSR12](https://www.php-fig.org/psr/psr-12/) #863
- Les documents `actes-automatique` générés par `actes-preversement-seda` ont désormais la typologie définie dans
  l'enveloppe métier ou une typologie par défaut

### Corrections

- Les étapes obligatoires des types de dossier étaient désactivées lors de l'enregistrement de l'onglet cheminement #939
- Ajout des informations de retour lors de l'utilisation du connecteur `depot-pastell` #930
- Les étapes n'étaient pas générées correctement lorsque l'on passait de 1 à 2 ou de 2 à 1 étapes identiques #925
- Autoriser la valeur de la clé `boundary` à ne pas être entourée par des doubles quotes lors des retours SOAP multi
  part #948
- Le test du `glaneur-sftp` avec un fichier d'exemple ne fonctionnait pas #718
- L'API ne répondait pas correctement lors de la modification de cheminement sur `helios-generique` #952

## [3.0.0] - 2019-10-14

### Ajouts

- Création d'un connecteur Bouchon SEDA #465
- Création d'un connecteur de dépôt Pastell afin de faire des communications "Pastell 2 Pastell" #472
- Ajout de la classe `StandardChoiceAction` permettant d'utiliser des actions de connecteur type pour les choix externes
- Ajout de la constante `RGPD_PAGE_PATH` permettant de mettre un fichier markdown contenant la politique vis à vis du
  RGPD #588
- Api de suppression de fichier #329
- Ajout de la propriété `edit-only` afin de permettre l'affichage d'éléments uniquement en mode édition.
- Ajout de la propriété `visionneuse-no-link` afin de permettre de supprimer le lien dans la présentation du dossier
- Ajout de la clé `max_file_size` qui permet de définir la taille maximale d'un fichier #809
- Ajout de la clé `max_multiple_file_size` qui permet de définir la taille maximale de l'ensemble des fichiers d'un
  champ multiple, cumulable avec `max_file_size` #809
- Ajout de la clé `threshold_size` qui permet de définir la taille limite acceptée de tous les fichiers du dossier
  cumulés #809
- Ajout de la clé `threshold_fields` qui permet de définir les champs de type `file` qui seront comptabilisés pour le
  calcul du seuil défini par `threshold_size` #809
- Possibilité de supprimer et exporter un connecteur dont la définition a été retirée #868
- Ajout du flux actes-reponse-prefecture #651
- Ajout du type de dossier mail sécurisé bi-directionnel

### Évolutions

- Modification des libellés et des icônes des boutons suivant la charte Libriciel #494
- Modification de la présentation de l'en-tête et du pied de page
- Modification de la page de login #488
- Connecteur i-Parapheur : Ajout d'une action pour vider le cache WSDL #464
- Page d'informations supplémentaire sur les travaux regroupés par verrou et par état #459
- Francisation et homogénéisation des noms des connecteurs bouchon #466
- Il est maintenant nécessaire de saisir les informations complémentaires pour l'envoi direct en GED sans passage par le
  TDT (actes, helios) #481 #437
- Les TDT peuvent maintenant utiliser Pastell pour le versement GED
- Amélioration de la navigation lors de la modification d'un document (onglet, champs de données externes) #136
- Modification des noms de fichier retour du Tdt pour actes #151
- Envoi du nom original du fichier actes au parapheur #133
- Ajout d'un bouton pour télécharger tous les fichiers d'un champ "fichier multiple" en même temps #185
- Le caractère de séparation des fichiers exportés est désormais le point-virgule (;) au lieu de la virgule (,) pour
  être cohérent avec l'import #23
- Généralisation de la barre de progression sur l'ensemble des téléchargements de fichier (dossier et connecteur) #527
- La propriété visionneuse est disponible sur les connecteurs
- Les bibliothèques javascript JQuery, Jquery-ui sont désormais gérées par composer
- La bibliothèque javascript de gestion des select zelect est remplacée par select2 (et gérée par composer)
- Passage à bootstrap 4 (géré par composer)
- L'action onchange est déclenchée également lorsque l'on envoie des données via l'API
- Optimisation/refactoring de la classe `ActionAutomatique` afin de supprimer des appels à la base de données inutiles #490
- Optimisation de l'indexation des documents #526
- Passage en PHP 7.2 #630
- Possibilité pour un flux d'utiliser plusieurs fois la même famille de connecteur #16
- Ajout d'une nouvelle propriété num-same-connecteur pour une action dans le fichier YML de définition d'un flux,
  permettant de spécifier le numéro d'ordre du connecteur parmi plusieurs connecteurs du même type.
- Il est possible de créer une autre classe pour la création des dossiers #699
- Les valeurs par défaut sont affectées à la création du dossier, quelle que soit la méthode de création (web, api,
  glaneur…) #699
- Lorsqu'un dépôt (en ged, sur un autre Pastell…) échoue, le dossier passe en erreur dans certains cas non
  récupérables. #702
- Les actions onChange sont réalisées dans la plupart des cas (modification via la console, via l'API, ajout et
  suppression de fichier) #329
- Le fichier PES des types de dossier `helios-generique` et `helios-automatique` est maintenant limité à une taille de
  128 MB #809
- Le total des fichiers "Acte" et "Autre document attaché " `actes-generique` et `actes-automatique` est maintenant
  limité à une taille de 150 MB #809
- Rationalisation du vocabulaire du gestionnaire de tâches (was: Démon Pastell) #708
- Affichage du commentaire du SAE sur l'accusé de réception et sur la réponse ainsi que de l'identifiant de l'archive #815
- Connecteur SEDA NG : ajout de la commande size `{{pastell:size:id_element_fichier}}` permettant d'obtenir la taille en
  octet #821
- Connecteur SEDA NG : ajout de la commande extract_zip `{{pastell:extract_zip:zip_file}}` permettant d'ajouter le
  contenu d'un fichier ZIP dans l'archive #869
- Un nouvel onglet "Retour GED" est disponible après l'envoi en GED avec le connecteur `depot-cmis`, il affiche les
  identifiants des documents déposés sur la GED #791
- Lors de la création d'un dossier, les valeurs par défaut des champs sont maintenant écrites et plus interprétées #906
- Lors de la création d'un dossier, les actions `onchange` des champs ayant une valeur par défaut sont exécutées #906
- Le cheminement est toujours visible sur les types de dossiers créés par le studio #906

### Corrections

- La propriété `read-only` ne fonctionnait pas sur les champs de type textarea #492
- Homogénéisation du cheminement d'un acte #155 #178 #174
- Lorsqu'une date n'était pas renseignée, alors on la remplaçait par 01/01/1970. On met désormais le champ à "vide" #278
- Correction d'un problème d'échappement de caractère sur le formulaire d'édition d'une entité #528
- Lorsque le résultat de la synchronisation LDAP ne retourne pas d'utilisateur, on l'indique clairement #518
- Correction d'une fuite mémoire sur les processeurs de logs lors de l'exécution d'action sur les connecteurs et les
  dossiers #555
- php 7.2, file_info renvoie `text/xml` à la place de `application/xml` #665
- Les informations sécurisées sur les connecteurs ne sont plus accessibles via l'API #659
- Correction de l'arbre des entités incorrect dans certains cas #664
- Les fichiers PES Acquit sont nommés correctement en fonction du nom du PES ALLER #750
- Correction d'un warning dans le bordereau SEDA NG si le content-type d'un fichier était interdit dans le profil #821
- Correction retour d'erreur api lors de la modification des type_pj d'actes #889
- actes, helios: empêcher que le fichier signé porte le même nom que le fichier original #921

### Suppressions

- Connecteur TDT : suppression du champ "AC du certificat du TDT" #503
- Le type de dossier envoyé au SAE n'est plus mis en erreur quand on ne récupère pas l'AR au bout d'un certain temps
  (action de connecteur-type uniquement) #497
- La colonne "entité" est supprimée sur la liste des dossiers (sur la présentation par défaut)
- Retrait de la navigation d'entité qui fait doublon avec le fil d'ariane
- Dépendances Mail et Mail_mime #626
- Modules PHP dans le test du système #626
- Les connecteurs `oasis-provisionning`, `openid-authentication` ainsi que le module `openid-authentication` ont été mis
  dans l'extension `pastell-compat-v2`
- Le flux `pdf-generique` ne propose plus ni l'alimentation via le glaneur `glaneur-doc`, ni la suppression automatique
  (remplacé par le connecteur de purge) #458
- Les classes spécifiques d'envoi en GED ne doivent plus être utilisées ou largement corrigées pour se baser sur
  connecteur-type/GEDEnvoyer car il y a un risque de dépôts multiples si on n'attrape pas correctement les exceptions
  émises par les connecteurs.
- Les connecteurs suivants ont été retirés du cœur de Pastell pour être mis dans l'extension `pastell-compat-v2` :
  `ged-ftp`, `ged-ssh`, `ged-webdav`, `smb`, `cmis`, `recuperation-fichier-local`, `recuperation-fichier-ssh`,
  `glaneur-local`, `glaneur-doc`, `creation-pes-aller`, `creation-document` (la plupart ne sont plus utilisables avec
  les types de dossier du cœur Pastell) #672
- Les inscriptions "citoyen" et "fournisseur" sont retirées car non-utilisées
- Suppression de la case à cocher "Module activé" dans le connecteur i-Parapheur
- Suppression du champ `ldap_dn` dans le connecteur LDAP, il faut désormais utiliser `ldap_login_attribute` #857
- Suppression du connecteur `message-connexion`, remplacé par le message d'information sur la configuration de la page
  de connexion #593

### Dépréciations

Les fonctions suivantes sont dépréciées et seront retirées dans une prochaine version majeure
- `EntiteContoler::fluxAction()`
- `FluxEntiteSQL::getAll()`
- `FluxEntiteSQL::isUsed()`
- Le script `redis-flush-all.php` est déprécié au profit de `general-update.php`
- la classe `Document` au profit de la classe `DocumentSQL`
- la table `collectivite_fournisseur` sera retirée dans la prochaine version
- Pour modifier la typologie des actes, il faut passer par le champ externalData `type_piece` et plus par les champs
  `type_acte` et `type_pj`
- `FluxDataStandard` à remplacer par `FluxDataSedaDefault`

## [2.0.15]

### Évolutions

- Ajout de la constante `NB_JOB_PAR_VERROU` (à éviter) #924

### Corrections

- Correction de l'arbre des entités incorrect dans certains cas (backport pastell 3.0) #664
- Les mails textes avec attachement provoquaient l'ajout d'une pièce jointe fantôme sur un serveur Outlook #893
- Correction pour les appels api patch externalData #905
- Les caractères multioctets pouvaient être tronqués lors de l'envoi au iparapheur #944

## [2.0.14] - 2019-09-03

### Évolutions

- Possibilité de supprimer tous les agents avant leur import (id_e=0) #646

### Corrections

- En cas d'envoi de dates trop précises pour la date de l'acte, la génération du bordereau SEDA ne peut pas se faire #751
- Les bordereaux PES étaient mal générés s'il y avait un accent dans LibelleCodCol #755
- Les PES retour contenant des accents étaient mal récupérés #861
- L'export CSV des utilisateurs n'utilisait pas le rôle sélectionné #862
- Le nombre d'utilisateurs trouvés lors d'une recherche ne correspondait pas au nombre d'utilisateurs retournés #862
- Les fichiers Word ne pouvaient pas être transformés en PDF dans `actes-generique` et `actes-automatique` #870

## [2.0.13] - 2019-06-13

### Ajouts

- Support du parapheur FAST pour les flux `actes-generique` et `actes-automatique` (nécessite l'installation de
  l'extension `pastell-docapost-fast`) #661
- Ajout d'un glaneur SFTP dont le fonctionnement est identique au glaneur local #650
- Possibilité de télécharger un fichier sur un serveur webdav via la fonction `get()` de la classe `WebdavWrapper`
- Possibilité d'ajouter des headers lors de l'envoi de documents via `WebdavWrapper::addDocument()`

### Évolutions

- S2low Global: ne plus se baser sur 'nom_flux_actes' pour la récupération de la classification #693
- Le connecteur de purge permet de modifier les propriétés éditables du document (ex: cocher la case envoi SAE) #692

### Corrections

- Implémenter `SAEConnecteur::getLastErrorCode()` pour assurer la rétrocompatibilité
- Le script crontab n'était pas correct #649
- flux `document-a-signer` : si le document n'est pas archivé sur le parapheur à la première tentative, le document ne
  peut plus poursuivre son chemin normalement #698
- flux `commande-generique` : si le document n'est pas archivé sur le parapheur à la seconde tentative, le document ne
  peut plus poursuivre son chemin normalement #698
- Il était possible d'uploader des fichiers sur des documents via API alors que les documents n'étaient pas éditables
  #662

## [2.0.12] - 2019-04-16

### Ajouts

- Ajout du script `installation/bulk-set-etat.php` permettant de changer en masse l'état de document #660
- Ajout d'un script `supervision/workspace_size_by_entite.php` permettant d'obtenir la taille des documents par entité #663

### Évolutions

- Implémentation de la nouvelle notice Actes 2.2 #657 :
  - La liste des types ne dépend plus que de la nature
  - On supprime le code 99_AU
  - La liste est ordonnée suivant l'ordre alphabétique du libellé
  - On met en tête les codes 99_XX

### Corrections

- La classe `CurlWrapper` pouvait accepter plusieurs fois le même header #656
- mailsec html: l'utilisation de %LINK% avec plusieurs utilisateurs ne renvoyait que le lien du premier destinataire #671

## [2.0.11] - 2019-03-14

***Cette version nécessite une modification de la base de données***

### Évolutions

- Sharepoint est maintenant utilisable via le connecteur `depot-webdav` #610
- Ajout de `max_execution_time` dans la configuration PHP à vérifier #647

### Corrections

- Refactoring du mail sécurisé afin de permettre l'ajout de fichier dans les réponses à des mails sécurisés #525
- La typologie des actes pouvait être incorrecte quand on supprimait un fichier après avoir sélectionné la typologie #569
- Le démon peut verrouiller des jobs dans des cas exceptionnels #571
- Reprise du calcul des fréquences #632
- Les documents helios n'étaient pas supprimables en état `info-tdt` #636
- Le filtre sur le rôle lors de la recherche d'utilisateur n'était pas conservé lors d'un changement de page #638
- Il n'y a plus besoin de s'abonner aux notifications Mail sécurisé pour les flux utilisant ce connecteur #642
  - **Les utilisateurs abonnés aux notifications `reception` et `reception-partielle` de flux hors mailsec (
    pdf-generique, flux spécifique...) doivent changer leurs notifications pour sélectionner le bon flux.**
- flux actes: permettre la modification de la typologie des pièces après la récupération i-parapheur #634
- Rester sur la page d'information après la création d'une entité #643
- Le script de migration a pu "oublier" d'encoder des tables en UTF-8,
  ce qui posait des problèmes de performance sur les jointures sur deux tables avec des encodages différents.
  Le script `script/bug/set-database-encoding-to-utf8.php` permet de pallier le problème. #613
- Ajout de la vérification de l'encodage des tables sur la page de test du système. #613

## [2.0.10] - 2018-12-12

***Cette version nécessite le passage du script script/plateform-update/2.0.x/to-2.0.10.php***

### Ajouts

- Actions des connecteur-type: mise à jour des actions Signature et ajout des actions SAE #484
- Ajout de la constante `JOURNAL_MAX_AGE_IN_MONTHS` permettant de savoir ce qu'il faut verser sur la table
  `journal_historique` #512
- Ajout de tests et d'information sur la page "Test du système" sur le journal #512
- Ajout de la constante `UPLOAD_CHUNK_DIRECTORY` pour le téléchargement partiel des fichiers
- Check de la base de données sur la page système #519

### Évolutions

- Ajout de la variable d'environnement docker `AUTHENTICATION_WITH_CLIENT_CERTIFICATE` permettant d'activer
  l'authentification par certificat client (désactivée par défaut) #507
- Possibilité d'ajouter une barre de progression pour l'upload des fichiers (propriété progress_bar) #17

### Corrections

- bugfix si doublon PES sur le Tdt #496
- Correction du hash de la politique de signature de la DGFip pour la signature locale des fichiers PES Aller. #475
- Correction des erreurs de lecture de fichier YAML sous Windows #455
- Problème de timezone dans SQLQuery #452
- Correction d'une page blanche lors du versement en GED via webdav qui échoue #440
- Correction d'une notice bloquante sur la création de document échangé avec la préfecture #486
- Correction du champ "passé par l'état" qui affichait tous les états de tous les documents dans la recherche
  avancée #441
- Inversion des champs "Expressions rationnelles pour associer les fichiers" et "Métadonnées du formulaire" dans le
  glaneur local pour plus de clarté #471
- Typo sur les flux helios (PES Retour -> PES Acquit) #470
- Si la taille d'un rôle dépassait les 32 caractères, les droits n'étaient pas attribués #501
- Correction du retour de l'API `/api/v2/entite/X/connecteur/Y/action/action-name` en cas d'erreur sur l'appel #509
- Correction d'un bug sur le flux commande : si le document n'est pas archivé sur le parapheur à la première tentative,
  le document ne peut plus poursuivre son chemin normalement #508
- Lorsque l'acte est en erreur sur s2low, on ne récupérait pas la raison de l'erreur #504
- Ajout de la colonne Verrou sur les connecteurs et les documents de la zone "Travaux programmés" #510
- Le script de purge du journal vers l'historique pouvait échouer de manière silencieuse #513
- La partie `Configuration PHP` du test du système ne comparait pas correctement les valeurs attendues et réelles #514
- La notification de rejet d'un pdf générique dans le parapheur n'était pas déclenchée sur la bonne action #515

## [2.0.9] - 2018-10-29

### Ajouts

- Ajout de la notification `tdt-error` dans le cas "Une erreur est survenue lors de l'envoi..." #449
- Ajout du domaine PES_Marche pour la génération du bordereau SEDA PES #479
- Connecteur S2low (nécessite la version 3.0.15 de S2low): Récupération des réponses de la préfecture (alimente le flux
  `actes-reponse-prefecture` de l'extension `pastell-supplement-v2`) #397
- Connecteur i-Parapheur : possibilité d'archiver les documents après leur récupération plutôt que de les effacer #457
- Connecteur Mail sécurisé : Gérer la substitution des mots clés référençant des données dans un fichier json lors de la
  création des mails (body & subject) #454
- Flux PDF générique : ajout d'un fichier de méta-données pour l'envoi au mail sécurisé
- Script permettant de récupérer une preuve au format texte d'une entrée du `journal_historique` #476
- Ajout de l'action commune `./action/CommonExtractionAction.php` et de la librairie `ExtractZipStructure.php` #483

### Corrections

- Il y avait un warning sur le bouton "Suivant" #480
- Il y avait un problème d'encodage sur le champ "reponse" du Mailsec #478
- Confirmation de la suppression des mails sécurisés #443
- Passage du test de génération des empreintes de bordereau PES en sha256 #442
- Pose d'un index sur la table `agent` (siren, matricule)
- Recherche avancée : Le champ `Dernier état` affichait tous les états de tous les documents lorsque l'entité ne
  possédait pas d'entité fille
- Le test d'enregistrement d'un warning se fait dans `pastell.log` et plus dans le log d'Apache
- Problème lors de l'envoi des mails sécurisés en HTML (pas de réception de la NDR)
- Il manquait la fonction `getPESRetourListe()` pour la classe `FakeTdT` #460
- Il manquait connecteur-type: TdT sur l'action `verif-tdt` du flux `actes-automatique` (du coup la fréquence n'était
  pas prise en compte) #462
- Annuaire MailSec: Sur le détail d'un contact le bouton supprimer retournait une erreur et il fallait des droits sur
  l'entité racine pour modifier un contact #467

## [2.0.8] - 2018-08-21

***Cette version nécessite une modification de la base de données***

***Cette version nécessite le passage du script script/plateform-update/2.0.x/to-2.0.8.php***

### Ajouts

- Ajout du caractère - comme séparateur de mot pour la recherche dans les champs select de collectivités #410
- Ajout d'un script pour modifier le mot de passe d'un utilisateur sur le serveur (`update-password.php`)
- Ajout de la fonction de l'API `/document/count` permettant de compter le nombre de documents par entités, types et
  actions #432
- Ajout de répertoire d'erreur pour les connecteurs `GlaneurLocal` #421
- Ajout d'un connecteur global `GlaneurLocal` permettant de vérifier les répertoires d'erreurs des connecteurs #421
- Ajout de l'`ADMIN_EMAIL` dans le test du système
- Ajout des éléments importants du php.ini dans le test du système
- Script d'extraction de la configuration extract-conf.php
- Action automatique LDAP de synchronisation des utilisateurs #430
- Script d'installation des fréquences par défaut #425
- Fonction `MemoryCache::flushAll()` permettant de vider le cache
- Ajout de la constante `CACHE_TTL_IN_SECONDS` (10 secondes par défaut)
- Un cache de `CACHE_TTL_IN_SECONDS` secondes est mis sur les éléments (connecteur, flux, connecteur-type, rôles)
  récupérés des extensions #418 #419 #420
- API : la fonction `/Utilisateur/Role/:id_u` renvoie maintenant la liste des droits en plus (modification v1 :
  `list-role-utilisateur.php`) #391
- API : ajout de l'API de fréquence de connecteurs #318
- Connecteur de purge : possibilité de programmer une autre action que Supprimer #399
- Connecteur de purge : déclenchement de l'action de manière asynchrone
- Connecteur de purge : possibilité de sélectionner les documents qui sont passés par un certain état #389
- Log : ajout du contexte (id_e, id_d, id_verrou, ...) sur les messages de logs #317

### Corrections

- Il manquait connecteur-type: SAE sur l'action `validation-sae` du flux `actes-automatique`
- Correction de l'expression PES Retour par PES Acquit dans `helios-generique` et `helios-automatique` #427
- Problème de retour sur la bonne page dans la navigation des documents
- Correction du lien de retour lorsque l'on ordonne la télétransmission des actes par lot
- Impossibilité de récupérer les classifications sur d'autres flux qu'actes générique sur le connecteur s2low global.
- La règle AR048 s'applique désormais aux actes de nature "contrat, conventions et avenants" et dont la classification
  commence par 4 #433
- La récupération d'un journal d'une taille importante utilisait un résultat bufferisé entraînant une forte consommation
  mémoire
- Lien url lors de la notification d'un acte acquitté
- En cas de fichier uploadé incorrectement, l'erreur n'apparaissait pas immédiatement et était donc difficile à tracer #376
- Flux PDF Générique : création d'une action pre-orientation qui permet d'avoir une action automatique vers orientation #435
- Flux Actes-* : ajout de l'action automatique sur la récupération de l'AR d'annulation #257
- Connecteur SEDA NG : les noms de fichier contenant un & généraient des bordereaux invalides

## [2.0.7] - 2018-07-18

***Cette version nécessite une modification (potentiellement longue, ajout d'un index) de la base de données***

### Ajouts

- Flux hélios: ajout de l'opération comptable (<Fonction V>) et de la nature comptable (<Nature V>). Profil_seda_pes_v3.1.0 #409
- Ajout d'un index sur `document_index` (name, value) et réduction de 128 à 64 octets du champ `field_name` #411
- Possibilité de supprimer le job d'un document
- Possibilité de supprimer les documents en `fatal-error`
- le CHANGELOG des extensions est disponible

### Évolutions

- Mail sécurisé : Possibilité d'envoyer un mail en HTML, possibilité de modifier la position du lien, possibilité de
  mettre des données provenant du flux #408
- Connecteur iParapheur: envoi de fichier de signature avec reconnaissance du format par iParapheur (pour la
  co-signature) #412
- Connecteur ged-ssh : les droits de dépôt sont fixés à 0666
- Connecteur seda-ng : ajout de la commande `connecteur_info` (la valeur est passée au générateur, mais n'affiche rien) #407
- Module actes : possibilité d'avoir un producteur variable sur les bordereaux SEDA en fonction de la présence de
  données à caractère personnel #407
- Module helios : si le fichier est en doublon sur le tdt, on passe le document en erreur
- Mail sécurisé : Possibilité d'envoyer un mail en HTML, possibilité de modifier la position du lien, possibilité de
  mettre des données provenant du flux #408
- Les fichiers copiés via SFTP sur le connecteur de dépôt peuvent être déposés avec un suffixe (ex: .part) #405
- Ajout du logger standard dans les classes connecteurs et dans les classes d'actions (flux ou connecteur) #398
- Flux `actes-automatique` et `actes-generique` : les objets peuvent avoir plusieurs lignes
- Améliorations des performances #423 #424
- Affichage de statistiques sur le système de fichier du workspace #422
- Connecteur Libersign : passage de la signature en sha256 #416

### Corrections

- BugFix: `GlaneurLocalDocumentCreator`: En cas de création de document non valide on ne retourne pas l'id_d alors on ne
  supprime pas l'élément glané. Maintenant on intercepte UnrecoverableException et on stoppe le traitement automatique.
- Connecteur i-Parapheur : test du retour du parapheur pour l'archivage, si l'archivage n'est pas ok, on ne fait pas
  l'action #406
- Correction d'un problème d'encodage de fichier dans la fonction `DonneesFormulaire::copyFile` #404
- Flux actes générique : suppression d'une erreur fatale si l'AR Actes n'est pas un fichier XML #401
- Actes générique : Erreur de nommage des fichiers revenant du Tdt quand le nom de l'objet comporte un / #236
- Connecteur de purge : on ne fait pas le traitement si l'action suppression n'est pas possible #388
- Il n'était pas possible de poster des fichiers avec le même nom sur le même élément Pastell #234
- Correction de la modification du champ externalData `connecteur_info` qui n'enregistrait pas les informations en POST
- Docker : mise à jour de libersign
- Il manquait connecteur-type: SAE sur l'action `validation-sae` du flux `actes-automatique`

## [2.0.6] - 2018-06-06

### Ajouts

- Fonction `DonneesFormulaire::getFileNumber()` permettant d'obtenir le nombre de fichiers d'un champ fichier multiple

### Évolutions

- Connecteur i-Parapheur
  - Fonction du connecteur parapheur permettant de récupérer les annexes ajoutées sur le parapheur après l'envoi

- Récupération des annexes de sortie du connecteur de signature pour les flux du cœur utilisant le parapheur

- Glaneur local: adaptation pour permettre l'utilisation des $matches au niveau des métadonnées

### Corrections

- Interface:
  - Correction du bug rendant impossible le changement de fréquence des notifications
- Librairie:
  - classe SSH2: suppression du test file_exists qui renvoie toujours false (depuis php7) pour la suppression du fichier
    glané #396
- Démarrage:
  - le démon redémarre correctement après un redémarrage de MySQL
- Connecteur as@lae:
  - correction d'un bug empêchant la récupération d'un identifiant de transfert contenant des espaces
- API:
  - Correction de l'inversion des APIs `modif-connecteur-entite` et `edit-connecteur-entite` #402

## [2.0.5] - 2018-04-30

### Ajouts

- Interface:
  - le CHANGELOG est disponible pour l'administrateur #336
- Installation:
  - script `add-action-connecteur.php` pour déclencher l'action d'un type de connecteur
  - contrôle sur la page système pour vérifier que Curl est compilé avec OpenSSL et pas NSS #322
  - contrôle sur la page système pour vérifier que l'encodage pour accéder à la base de données est bien UTF-8 #293
- API V2:
  - fonction de l'API PATCH `/entite/:id_e/document/:id_d/externalData/:field` oubliée jusqu'ici
- Flux Actes: ~Flux
  - ajout des actes V2 (envoi papier + typologie des pièces)
- Divers:
  - nouvelle action `DefautNotify` permettant de passer par l'état et notifier
  - fonction `CurlWrapper:getLastOutput()` pour récupérer la dernière sortie de curl

### Évolutions

- Interface:
  - les entités mères et filles ne sont plus au même niveau dans "Navigation dans les collectivités" #368
  - prise en compte du filtre lors du traitement par lot lorsqu'il est défini #369
  - mails sécurisés : amélioration de l'affichage demande des mots de passe #358
- Connecteur as@lae:  ~Connecteur
  - possibilité d'envoyer les archives sur le connecteur as@lae par morceaux (pour dépasser la limite des 2Go des
    versions 1.6) #339
- Flux Hélios: ~Flux
  - ajout de la possibilité de supprimer le document Pastell une fois archivé sur le SAE pour les flux
    `helios-generique`et `helios-automatique`
- Flux PDF générique: ~Flux
  - le champ `is_recupere` (mail récupéré) est maintenant mis à jour après l'état "Reçu" (égal à 1). Il est donc
    renseigné avec les métadonnées envoyées en GED2 #341
  - les annexes sont maintenant transmises au i-Parapheur #360
  - changement du libellé du lien "Liste des sous-types" sur `pdf-generique` et `doc-a-faire-signer` #357
  - redirection sur le flux PDF Générique vers un onglet lorsqu'on clique sur enregistrer #359

### Corrections

- Interface:
  - le lien suivant sur la liste des utilisateurs renvoyait sur le détail de l'entité
  - un bug rendait impossible la modification d'une entité de base d'un utilisateur #328
  - un bug permettait de supprimer une entité référencée comme entité de base d'un utilisateur #329
  - le champ dernier état de la recherche avancée n'affiche que les états liés au type du document sélectionné #187
  - suppression du bouton *modifier* sur les connecteurs si ceux-ci ne contiennent pas de formulaires #371
  - suppression du message d'erreur et ajout de la redirection vers la page demandée lors de l'authentification CAS #363
  - adullact-projet -> libriciel dans le commentaire du connecteur Libersign #349
- Installation:
  - correction du fichier de configuration Apache de l'installation pour Libersign #311
  - le script `installation/bulk-action-auto.php` nettoie maintenant les actions déjà en cours #326
  - Fix de l'installation sous CentOS : la configuration de cloudooo prend en compte l'utilisateur apache défini dans
    `DAEMON_USER` #370
- Compatibilité API V1:
  - le tableau JSON est systématiquement encodé en string #338
  - décoder les données issues de l'API avant d'appliquer les filtres de contrôle #362
  - vérification systématique du droit d'édition pour les actions (se faisait via l'API ou via des rules explicites) #347
  - les entrées de `receive-file.php` étaient incorrectes (field => field_name et num=>file_number)
  - la recherche de documents par type ne renvoyait plus d'erreur lorsque l'utilisateur n'avait pas les droits de lecture #394
- Démon Pastell:
  - bug sur la fréquence des connecteurs sur ie11 #342
  - suppression des jobs sur les documents si on en réinscrit un nouveau #305
  - la surveillance du démon prend en compte les jobs uniquement si ceux-ci sont en retard et qu'ils ont tourné au moins
    une fois
  - pose d'un verrou avant la lecture ou l'écriture d'un fichier YML, cela pouvait entraîner des disparitions de
    données en cas de forte charge #330
- Connecteur LDAP: ~Connecteur
  - suppression de l'encode en ISO-8859 lors de la synchronisation LDAP
  - modification de la description de l'attribut pour le connecteur LDAP (sensibilité des attributs à la casse) #374
- Connecteurs de dépôt: ~Connecteur
  - correction du test d'existence de répertoire ou fichier
  - retrait des 'Expérimental' pour les développements en cours #345
- Connecteur glaneur-local : #346 ~Connecteur
  - désactivation du traitement du glaneur en cas d'erreur lors de la suppression ou du déplacement du fichier récupéré
  - lister le contenu des répertoires
  - permettre le test via un fichier exemple
  - les propriétés multiples n'étaient pas prises en compte
- Connecteur SEDA NG:  ~Connecteur
  - correction des balises repeat ajoutées à la fin des enfants du noeud parent plutôt qu'immédiatement après le noeud
    en question
  - possibilité de mixer les annotations repeat avec les autres annotations au sein du même commentaire #340
  - correction d'un bug si on essaye de mettre des caractères de contrôle XML dans un noeud texte (&) #236
  - correction d'un problème de comptage du nombre de propriétés dans le connecteur SEDA-NG #304
  - correction autorisant les fichiers commençant par `-` lors du versement au SAE #381
  - la commande pastell:now du connecteur SEDA-NG prend en compte un paramètre de formatage de date. Le format est celui
    de la [fonction PHP date](http://php.net/manual/fr/function.date.php). #379
  - possibilité de traiter le cas des repeat dans les repeat.
  - possibilité de traiter les sous-répertoires pour la génération d'archive
- Génération du bordereau SEDA PES:
  - date du PES ACQUIT/NACK, si inexistante (flux antérieurs à 2014) date du PES_Aller #343
  - correction d'un warning lors de la génération d'un bordereau SEDA PES ne contenant pas de PJ.
  - si le LibelleCodBud n'est pas disponible, on met le CodCol à la place
- Flux Hélios: ~Flux
  - l'objet du PES ne disparaît plus s'il est déjà mis #373
  - correction de l'ordre des champs de recherche avancée pour les modules helios #372
  - récupération de l'erreur Helios en cas d'erreur sur le TdT #375
  - helios-automatique: il manquait l'action `prepare-iparapheur` #395
- Flux Actes: ~Flux
  - correction du bouton "Transmettre au TdT" présent alors que le doc a été envoyé #306
  - Actes : Si le certificat de dépôt est sans login/mot de passe alors il y a une limitation sur le certificat de
    télétransmission qui doit aussi être sans login/passe #385
  - Actes-preversement-seda : passage en majuscule du numéro interne pour les versements vers `actes-automatique`
- Flux Commande: #276 ~Flux
  - possibilité de choisir l'envoi en GED alors que le document a commencé le cheminement
  - le bouton d'envoi au i-parapheur était de nouveau visible en cas de modification
  - si le libellé de la commande contenait des caractères de contrôle, on ne pouvait pas envoyer le document au parapheur

## [2.0.4] - 2018-02-08

### Ajouts

- Connecteur creation-pes-aller #332 ~Connecteur
- Connecteur glaneur-local permettant de glaner n'importe quel fichier sans manifest
- Flux préversement actes permettant avec l'utilisation du glaneur précédent de faire du versement à partir d'un export
  SRCI ou FAST
- force-delete-connecteur et force-delete-module pour la suppression des éléments et documents obsolètes (test du
  système) lors du passage 1.4 -> 2

### Évolutions

- Le flux commande générique peut être automatique
- Possibilité de choisir un type de dépôt "Fichiers à la racine" pour les connecteurs de dépôt #334 ~Evolution ~Connecteur

### Corrections

- Bug sur les fichiers de méta-données non traités correctement par le connecteur glaneur doc
- Suppression d'un bouton utilisé dans le développement apparu en 2.0.3 sur le connecteur dépôt CMIS
- Bordereau SEDA incorrect sur le parsing des gros fichiers PES
- Bug sur le connecteur mailsec qui ne prenait pas en compte le return-path du connecteur `UndeliveredMail`
- Bug sur les fichiers envoyés en GED qui étaient considérés comme des fichiers de type "texte"
- Bug sur les métadonnées incorrectes (en XML) lors de l'envoi en GED avec le connecteur `depot-cmis`
- Correctif sur la compatibilité du retour des fonctions de l'API V1 :
  - `action-connecteur-entite.php` "1" à la place de true
  - les réponses ne sont plus en mode pretty-print (pour les appels V1)

## [2.0.3] - 2017-12-13

### Ajouts

- Constante `LOG_LEVEL`
- Connecteur Glaneur de document
- Flux Document PDF (Générique)

### Évolutions

- Modification des droits lors du dépôt d'un fichier SSH (ancien connecteur)
- Ajout de Monolog pour la gestion des logs (https://github.com/Seldaek/monolog)
- Logs des actions, des workers, des appels de l'API et du démon

### Corrections

- Correctif majeur sur la compatibilité du retour des fonctions de l'API V1 :
  - action.php:result "1" à la place de true
  - modif-document.php:formulaire_ok "1" à la place de 1
  - renvoi d'une erreur 400 à la place d'une erreur 200
- modification menu gauche sur "nouveau utilisateur" #247
- Correction fichier avec des caractères accentués (compatibilité V1)
- Typo fonctionnement libersign actes et helios
- Notice sur envoi i-Parapheur si la chaîne métadata est mal formée #325
- Notice sur envoi s2low si pas de droit sur s2low #324

## [2.0.2] - 2017-11-24

### Ajouts

- Possibilité d'envoyer n'importe quelle métadonnée au i-Parapheur (flux à modifier) #309
- Support partiel du traitement par lot sur une recherche avancée (les redirections ne retournent pas sur la recherche) #312

### Évolutions

- Journalisation de la consultation unitaire des documents (mail sécurisé)
- Ajout de la compatibilité Libersign V1 dans le docker

### Corrections

- Prise en compte du paramètre action_param pour l'appel API de l'action d'un connecteur
- Correction sur la bibliothèque de mail HTML
- Correction de la signature locale (actes et helios) qui n'était pas fonctionnelle
- La mise à jour automatique de la page démon est à nouveau fonctionnelle
- Problème archivage i-Parapheur en cas de full disk (uniquement pour les flux standard) #313
- Problème de sélection des actions sur la fréquence des connecteurs
- Compatibilité de l'API V1 : la clé `action-possible` n'était plus générée sur la fonction `detail-document.php`

## [2.0.1] - 2017-11-08

### Ajouts

- Connecteur d'entité permettant les purges (Expérimental)
- Connecteur de dépôt "Nouvelle génération" (remplace les connecteurs GED) (Expérimental)
- Connecteur de dépôt local (Expérimental)
- Connecteur de dépôt WebDAV (Expérimental)
- Connecteur de dépôt CMIS (Expérimental)
- Connecteur de dépôt FTP (Expérimental)
- Connecteur de dépôt SFTP (Expérimental)
- Détail des connecteurs dans la partie configuration

### Évolutions

- La taille du libellé des connecteurs est portée de 32 caractères à 128 caractères
- Ajout de la clé de premier niveau "heritage" dans le fichier YAML des connecteurs d'entité.
  Cette clé permet de merge le fichier avec un autre fichier défini dans le répertoire `common-yaml` (Expérimental)
- Les exceptions `RecoverableException` et `UnrecoverableException` ont leur propre fichier pour une utilisation plus
  simple
- Les actions de connecteurs peuvent être partagées entre connecteurs
  (soit dans le répertoire action de Pastell, soit dans n'importe quel connecteur)

### Corrections

- En mode console, on affiche les erreurs sorties de `ChoiceActionExecutor`
- Ajout d'une fonction du model `DocumentActionEntite::getDocumentOdlerThanDay`
- L'API V1 retournait un code d'erreur 201 au lieu de 200 qui n'était pas attendu par les clients V1
- Bug dans le flux changement d'email (impossible de créer un flux changement d'email)
- Bug sur l'API V1 : les données doivent être passées en latin1 pour faire comme sur une V1

### Dépréciations

- La majorité des fonctions de `GEDConnecteur` sont dépréciées et seront retirées dans la prochaine version mineure
