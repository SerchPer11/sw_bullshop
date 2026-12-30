export const carrierOptions = [
    { id: '1', label: 'DHL' },
    { id: '2', label: 'FedEx' },
    { id: '3', label: 'UPS' },
    { id: '4', label: 'Estafeta' },
    { id: '5', label: 'Redpack' },
    { id: '6', label: 'Paquete Express' },
    { id: '7', label: 'Correos de México' },
    { id: '8', label: 'J&T' },
    { id: '9', label: 'Otro' },
];

export function carrierLabel(carrier) {
    return carrierOptions.find(option => option.id === String(carrier))?.label ?? 'Otro';
}
