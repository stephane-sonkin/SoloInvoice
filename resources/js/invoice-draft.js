/**
 * Live totals of the "New invoice" page (registered with Alpine.data).
 *
 * Everything is computed in whole cents, like on the server, which has the last word:
 * it recalculates the invoice from the database when the form is sent.
 *
 * `amounts`  : time entry id => amount in cents, only for the entries that can be invoiced.
 * `selected` : ids (as text) of the ticked entries.
 * `taxRate`  : in percent, 0 when no tax is charged.
 */
export default (amounts, selected, taxRate) => ({
    amounts,
    selected,

    get subtotal() {
        return this.selected.reduce((sum, id) => sum + (this.amounts[id] ?? 0), 0);
    },

    get tax() {
        return Math.round((this.subtotal * taxRate) / 100);
    },

    get total() {
        return this.subtotal + this.tax;
    },

    selectAll() {
        this.selected = Object.keys(this.amounts);
    },

    clear() {
        this.selected = [];
    },

    // Same format as <x-money>: 187500 gives "$1,875.00".
    money(cents) {
        return '$' + (cents / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    },
});
