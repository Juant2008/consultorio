// DEPRECADO: esta copia de la raíz no debe ejecutarse.
// El notificador canónico es notificador-facturas/notificador_local.js,
// que escribe whatsapp_notificado / whatsapp_mora en LOCAL y REMOTO.
console.warn('⚠️ notificador_local.js de la raíz está en desuso; usa notificador-facturas/notificador_local.js.');
process.exit(0);

const { default: makeWASocket, useMultiFileAuthState, DisconnectReason } = require('@whiskeysockets/baileys');
const mysql = require('mysql2/promise');
const pino = require('pino');

// CONFIGURACIÓN DB LOCAL
const dbConfig = {
    host: 'localhost',
    user: 'root',
    password: '',
    database: 'venezon'
};

// CONFIGURACIÓN DE TIEMPOS
const INTERVALO_REVISION = 30000; // Revisar cada 30 segundos

async function startNotificador() {
    const { state, saveCreds } = await useMultiFileAuthState('auth_info_local');
    
    const sock = makeWASocket({
        auth: state,
        logger: pino({ level: 'silent' }),
        printQRInTerminal: true,
        browser: ["Notificador Local", "Chrome", "1.0.0"]
    });

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('connection.update', (update) => {
        const { connection, lastDisconnect } = update;
        if (connection === 'close') {
            const shouldReconnect = (lastDisconnect.error instanceof Error && lastDisconnect.error.message !== 'Logged Out');
            if (shouldReconnect) startNotificador();
        } else if (connection === 'open') {
            console.log('🚀 Notificador Local conectado exitosamente');
        }
    });

    // Iniciar el ciclo de monitoreo
    setInterval(() => procesarFacturas(sock), INTERVALO_REVISION);
}

async function procesarFacturas(sock) {
    let pool;
    try {
        pool = await mysql.createPool(dbConfig);

        // --- 1. NOTIFICACIÓN INMEDIATA ---
        // Buscamos facturas no pagadas y que no hayan sido notificadas al inicio
        const [nuevas] = await pool.execute(
            `SELECT f.id_factura, f.nro_factura, f.total, f.id_cliente, f.id_vendedor 
             FROM tab_facturas f 
             WHERE f.pagada = 'NO' AND f.whatsapp_notificado = 'NO'`
        );

        for (const f of nuevas) {
            await enviarNotificacionInmediata(sock, pool, f);
        }

        // --- 2. NOTIFICACIÓN DE MORA (30 DÍAS) ---
        // Buscamos facturas no pagadas, no notificadas por mora, y con más de 30 días de antigüedad
        const [morosas] = await pool.execute(
            `SELECT f.id_factura, f.nro_factura, f.total, f.id_cliente, f.id_vendedor 
             FROM tab_facturas f 
             WHERE f.pagada = 'NO' 
             AND f.whatsapp_mora = 'NO' 
             AND DATEDIFF(CURDATE(), f.fecha_reg) >= 30`
        );

        for (const f of morosas) {
            await enviarNotificacionMora(sock, pool, f);
        }

    } catch (error) {
        console.error("Error en ciclo de monitoreo:", error);
    } finally {
        if (pool) await pool.end();
    }
}

async function enviarNotificacionInmediata(sock, pool, factura) {
    try {
        // Obtener datos del cliente y vendedor
        const [[cliente]] = await pool.execute("SELECT nombres, celular FROM tab_clientes WHERE id_cliente = ?", [factura.id_cliente]);
        const [[vendedor]] = await pool.execute("SELECT nombre, celular_vendedor FROM tab_vendedores WHERE id_vendedor = ?", [factura.id_vendedor]);

        if (cliente && vendedor) {
            const msgCliente = `📄 *Aviso de Facturación*\n\nHola *${cliente.nombres}*, se ha generado la factura *#${factura.nro_factura}* por un monto de *$${factura.total}*.\n\nQuedamos atentos a su pago. 🚗`;
            const msgVendedor = `✅ *Nueva Venta Registrada*\n\nHola *${vendedor.nombre}*, se ha emitido la factura *#${factura.nro_factura}* al cliente *${cliente.nombres}* por *$${factura.total}*.`;

            await sock.sendMessage(formatPhone(cliente.celular), { text: msgCliente });
            await sock.sendMessage(formatPhone(vendedor.celular_vendedor), { text: msgVendedor });

            // Marcar como notificado
            await pool.execute("UPDATE tab_facturas SET whatsapp_notificado = 'SI' WHERE id_factura = ?", [factura.id_factura]);
            console.log(`[Inmediata] Notificada factura #${factura.nro_factura}`);
        }
    } catch (e) { console.error(`Error notificando factura ${factura.id_factura}:`, e); }
}

async function enviarNotificacionMora(sock, pool, factura) {
    try {
        const [[cliente]] = await pool.execute("SELECT nombres, celular FROM tab_clientes WHERE id_cliente = ?", [factura.id_cliente]);
        const [[vendedor]] = await pool.execute("SELECT nombre, celular_vendedor FROM tab_vendedores WHERE id_vendedor = ?", [factura.id_vendedor]);

        if (cliente && vendedor) {
            const msgCliente = `⚠️ *RECORDATORIO DE PAGO*\n\nEstimado *${cliente.nombres}*, le informamos que su factura *#${factura.nro_factura}* presenta un retraso de más de 30 días. Monto pendiente: *$${factura.total}*.\n\nPor favor, gestione su pago a la brevedad.`;
            const msgVendedor = `🚩 *ALERTA DE MORA*\n\nHola *${vendedor.nombre}*, el cliente *${cliente.nombres}* tiene la factura *#${factura.nro_factura}* vencida por más de 30 días. Monto: *$${factura.total}*.`;

            await sock.sendMessage(formatPhone(cliente.celular), { text: msgCliente });
            await sock.sendMessage(formatPhone(vendedor.celular_vendedor), { text: msgVendedor });

            // Marcar como notificado por mora
            await pool.execute("UPDATE tab_facturas SET whatsapp_mora = 'SI' WHERE id_factura = ?", [factura.id_factura]);
            console.log(`[Mora] Notificada factura #${factura.nro_factura}`);
        }
    } catch (e) { console.error(`Error notificando mora factura ${factura.id_factura}:`, e); }
}

function formatPhone(phone) {
    if (!phone) return '0000000000';
    let clean = phone.replace(/\D/g, '');
    if (clean.startsWith('0')) clean = clean.substring(1);
    if (!clean.startsWith('58')) clean = '58' + clean;
    return `${clean}@s.whatsapp.net`;
}

startNotificador();