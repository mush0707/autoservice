package main

// Every line the person reads (B-LAUNCH-12): Armenian, plain, saying what happens and what to do.
const (
	txtTitle          = "Ավտոսերվիս — գործարկիչ %s"
	txtAlreadyRunning = "Գործարկիչն արդեն բաց է մեկ այլ պատուհանում։ Օգտվեք նրանից։"
	txtOS             = "Համակարգը՝ %s"
	txtOSBad          = "Այս համակարգչում Ավտոսերվիսը չի աշխատի՝ պետք է Windows 10 (22H2) կամ Windows 11, 64-բիթ։ (%v)"
	txtPressEnter     = "Սեղմեք Enter՝ պատուհանը փակելու համար։"

	txtWSLMissing   = "WSL 2-ը (Linux-ի ենթահամակարգը, որի վրա աշխատում է Docker-ը) տեղադրված չէ։"
	txtWSLAsk       = "Տեղադրե՞մ այն հիմա։ Windows-ը կխնդրի ադմինիստրատորի թույլտվություն։ [ա/ո]"
	txtWSLInstall   = "Տեղադրում եմ WSL 2-ը…"
	txtDockerAsk    = "Ներբեռնե՞մ (մոտ 600 ՄԲ) և տեղադրե՞մ Docker Desktop-ը։ Windows-ը կխնդրի ադմինիստրատորի թույլտվություն։ [ա/ո]"
	txtDockerMiss   = "Docker Desktop-ը տեղադրված չէ։ Ավտոսերվիսն աշխատում է նրա մեջ։"
	txtDownloading  = "Ներբեռնում եմ Docker Desktop-ը Docker-ի կայքից…"
	txtProgress     = "  %d%% (%d / %d ՄԲ)"
	txtVerifying    = "Ստուգում եմ ներբեռնված ֆայլի ստորագրությունը (Docker Inc)…"
	txtBadInstaller = "Ներբեռնված ֆայլը Docker-ինը չէ կամ վնասված է, չեմ գործարկում։ (%v)"
	txtInstalling   = "Տեղադրում եմ Docker Desktop-ը (մի քանի րոպե)…"
	txtDeclined     = "Առանց ադմինիստրատորի թույլտվության տեղադրել չեմ կարող։ Նորից բացեք autoservice.exe-ն, երբ պատրաստ լինեք։"
	txtNotInstalled = "Առանց դրա Ավտոսերվիսը չի աշխատի։ Նորից բացեք autoservice.exe-ն, երբ պատրաստ լինեք։"
	txtInstallFail  = "Տեղադրումը չհաջողվեց։ (%v)"
	txtRestart      = "Պատրաստ է։ Վերագործարկեք համակարգիչը (Restart), հետո նորից բացեք autoservice.exe-ն՝ կշարունակեմ այնտեղից։"

	txtDockerStart   = "Գործարկում եմ Docker Desktop-ը (մինչև 4 րոպե)…"
	txtDockerNoStart = "Docker-ը չգործարկվեց։ Բացեք Docker Desktop-ը ձեռքով (ընդունեք պայմանները, եթե հարցնի), սպասեք, մինչև գրի «Engine running», հետո նորից բացեք autoservice.exe-ն։"
	txtDockerReady   = "Docker-ը աշխատում է։"

	txtEnvWritten  = "Ստեղծեցի կարգավորումների ֆայլը (autoservice.env)՝ նոր գաղտնաբառով։ Մի ջնջեք այն։"
	txtFirstBuild  = "Առաջին գործարկում է՝ հավաքում եմ ծրագիրը։ Սա կարող է տևել 10–20 րոպե, պատուհանը մի փակեք։"
	txtStarting    = "Գործարկում եմ Ավտոսերվիսը…"
	txtWaiting     = "Սպասում եմ, որ ծրագիրը պատրաստ լինի…"
	txtMigrating   = "Թարմացնում եմ բազայի կառուցվածքը…"
	txtSeeding     = "Լցնում եմ սկզբնական տվյալները (մուտքի հաշիվ, պահեստի տեղեր, գրադարաններ)…"
	txtStartFail   = "Ավտոսերվիսը չգործարկվեց։ (%v)"
	txtStartHint   = "Ընտրեք «Մատյան»՝ մանրամասների համար, կամ «Բացել»՝ նորից փորձելու համար։"
	txtOpened      = "Ավտոսերվիսը բաց է՝ %s"
	txtRunning     = "Ավտոսերվիսն աշխատում է՝ տարբերակ %s"
	txtNoVersion   = "Չգիտեմ այս տարբերակի համարը (version.txt չկա)։ Առաջին «Թարմացնել»-ը կորոշի այն։"
	txtStateBroken = "Գործարկիչի վիճակի ֆայլը (launcher-state.json) վնասված է։ (%v)"

	txtMenu = `
  1  Բացել        — բացել Ավտոսերվիսը բրաուզերում
  2  Թարմացնել    — բերել նոր տարբերակը
  3  Կանգնեցնել   — կանգնեցնել Ավտոսերվիսը
  4  Մատյան       — վերջին 200 տողը ծրագրի մատյանից
  5  Ելք          — փակել այս պատուհանը (Ավտոսերվիսը կշարունակի աշխատել)`
	txtChoose = "Ընտրեք թիվը և սեղմեք Enter՝"
	txtWrong  = "Այդպիսի ընտրություն չկա․ գրեք 1-ից 5 թիվ։"

	txtUpdateOff     = "Թարմացումն այս .exe-ում միացված չէ (բանալին դրված չէ)։ Դիմեք Ավտոսերվիսի մատակարարին։"
	txtUpdateFetch   = "Ստուգում եմ նոր տարբերակը GitHub-ում…"
	txtUpToDate      = "Արդեն վերջին տարբերակն է՝ %s։"
	txtUpdating      = "Թարմացնում եմ %s → %s։ Ավտոսերվիսը շարունակում է աշխատել, մինչև նորը պատրաստ լինի…"
	txtUpdated       = "Թարմացված է՝ %s։ Թարմացրեք էջը բրաուզերում։"
	txtUpdateFail    = "Թարմացումը չհաջողվեց․ %s"
	txtStopped       = "Ավտոսերվիսը կանգնեցված է։ «Բացել»-ը նորից կգործարկի այն։"
	txtStopFail      = "Կանգնեցնել չհաջողվեց։ (%v)"
	txtBye           = "Պատուհանը փակվում է։ Ավտոսերվիսը շարունակում է աշխատել՝ %s"
	txtLogsFail      = "Մատյանը չկարդացվեց։ (%v)"
	txtNewVersion    = "Կա նոր տարբերակ՝ %s։ Ընտրեք «Թարմացնել»։"
	txtNewNotes      = "Ինչ է նոր․ %s"
	txtTrennityOff   = "trennity-ի կապը կարգավորված չէ (launcher.json)․ աշխատում եմ առանց նրա։"
	txtTrennityDown  = "trennity-ին միանալ չհաջողվեց․ աշխատում եմ առանց նրա։ (%v)"
	txtOpenBrowserNo = "Բրաուզերը չբացվեց։ Բացեք այս հասցեն ձեռքով՝ %s"
)
