<?php
// Archivo editorial. Cada entrada identifica a quién afecta, nunca se hereda por afiliación.
return [
    'XV'=>[
        // Tribunal de Cuentas, informe 1616, anexo I. Importes en céntimos.
        // Formación, gastos dentro del límite, envíos fuera del límite, reducción propuesta.
        'cuentas'=>[
            'PP'=>[['Partido Popular',1087035331,726097413,0]],
            'PSOE'=>[['PSOE',952472420,653298615,713998],['PSC',172176776,116783103,5485]],
            'VOX'=>[['Vox',317003700,493340668,391570]],
            'SUMAR'=>[['Sumar',337200118,182028231,741886]],
            'Junts'=>[['Junts',83940571,126017195,17850841]],
            'ERC'=>[['ERC',60321244,38616707,0]],
            'EH Bildu'=>[['EH Bildu',39920501,40585082,0]],
            'PNV'=>[['EAJ-PNV',79872641,46019403,0]],
            'Mixto'=>[['BNG',66752005,0,0],['Coalición Canaria',42462116,0,0],['UPN',13572772,13206216,1126146]],
        ],
        'votos'=>[
            's11-v006'=>'Operación Cataluña',
            's11-v007'=>'Atentados de Barcelona y Cambrils',
            's11-v008'=>'Espionaje con Pegasus y Candiru',
            's33-v014'=>'Compra de material sanitario en la pandemia',
            's98-v020'=>'Gestión de la DANA de octubre de 2024',
            's115-v006'=>'Apagón de abril de 2025 · propuesta de Tellado y otros diputados',
            's115-v007'=>'Apagón de abril de 2025 · propuesta de PSOE y Sumar',
        ],
        'expedientes'=>[
            'PP'=>[[
                'titulo'=>'La reforma de la sede de Génova','ambito'=>'Partido Popular · responsabilidad civil',
                'estado'=>'Responsabilidad civil subsidiaria',
                'texto'=>'El Supremo confirmó la responsabilidad civil subsidiaria del partido por la defraudación tributaria ligada a las obras de su sede. La condena penal recayó en personas físicas. Las obras son anteriores a la XV legislatura.',
                'hitos'=>[
                    ['2024-11-15','RTVE recoge la decisión del Tribunal Supremo','https://www.rtve.es/noticias/20241115/ts-confirma-delito-defraudacion-tributaria-caso-papeles-barcenas-pero-reduce-penas-prision/16332262.shtml'],
                ],
            ]],
            'PSOE'=>[[
                'titulo'=>'Contratos de mascarillas','ambito'=>'José Luis Ábalos · ex secretario de Organización del PSOE',
                'estado'=>'Condena individual',
                'texto'=>'El Tribunal Supremo condenó al exministro por hechos relacionados con compras de mascarillas y contrataciones en empresas públicas. Ábalos había dejado el Grupo Socialista en febrero de 2024. La sentencia afecta al exministro, sin extender responsabilidad a los grupos en los que estuvo.',
                'hitos'=>[
                    ['2024-03-05','El Congreso publica su salida del Grupo Socialista y su paso al Mixto','https://www.congreso.es/public_oficiales/L15/CONG/BOCG/D/BOCG-15-D-99.PDF#page=8'],
                    ['2026-06-22','RTVE informa de la sentencia del Tribunal Supremo','https://amp.rtve.es/noticias/20260622/sentencia-supremo-caso-mascarillas-abalos-koldo/17108722.shtml'],
                    ['2026-07-15','La defensa solicita la nulidad de la sentencia','https://www.rtve.es/noticias/20260715/abalos-pide-anular-su-sentencia-24-anos-carcel-asegurar-debio-juzgarle-audiencia-nacional/17158039.shtml'],
                ],
            ]],
            'VOX'=>[[
                'titulo'=>'Ingresos de actividades promocionales','ambito'=>'Vox · financiación del partido',
                'estado'=>'Sanción anulada',
                'texto'=>'El Tribunal de Cuentas consideró que ciertos ingresos de 2018 a 2020 eran donaciones sin identificar. El Supremo anuló la sanción por falta de prueba. Se conserva el recorrido del expediente para que quede visible la anulación.',
                'hitos'=>[
                    ['2025-04-30','El Tribunal de Cuentas comunica la sanción','https://tcu.es/es/Comunicacion-y-Espacio-Divulgativo/El-Pleno-del-Tribunal-de-Cuentas-sanciona-a-la-formacion-Vox/'],
                    ['2026-06-05','RTVE informa de la anulación por el Tribunal Supremo','https://www.rtve.es/noticias/20260605/supremo-anula-sancion-860000-euros-del-tribunal-cuentas-vox/17102404.shtml'],
                ],
            ]],
            'Junts'=>[[
                'titulo'=>'Contratos de la Institució de les Lletres Catalanes','ambito'=>'Laura Borràs · expresidenta de Junts',
                'estado'=>'Condena individual con indulto parcial',
                'texto'=>'La condena por prevaricación y falsedad documental se refiere a su gestión al frente de la institución cultural catalana. El indulto parcial redujo la pena de prisión a dos años. El grupo parlamentario queda fuera de la condena.',
                'hitos'=>[
                    ['2026-07-29','El BOE publica el Real Decreto 670/2026 de indulto','https://www.boe.es/diario_boe/txt.php?id=BOE-A-2026-16525'],
                    ['2026-09-04','RTVE informa de la aplicación del indulto por el tribunal catalán','https://www.rtve.es/noticias/20260904/tsj-cataluna-aplica-indulto-a-laura-borras-abre-puerta-a-suspender-dos-anos-prision/17211999.shtml'],
                ],
            ]],
        ],
    ],
];
