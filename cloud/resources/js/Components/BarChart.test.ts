import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import BarChart from '@/Components/BarChart.vue';

const rows = [
    { label: 'Lumi Mokotów', value: 300, display: '3 zł' },
    { label: 'Lumi Praga', value: 100, display: '1 zł' },
];

describe('BarChart', () => {
    it('hides the picture from screen readers and offers the same numbers as a table', () => {
        const wrapper = mount(BarChart, { props: { title: 'Przychód', rows, valueLabel: 'Przychód' } });

        expect(wrapper.find('.hbars').attributes('aria-hidden')).toBe('true');
        expect(wrapper.find('summary').text()).toBe('Pokaż dane w tabeli');
        expect(wrapper.findAll('tbody tr').map((r) => r.text())).toEqual(['Lumi Mokotów3 zł', 'Lumi Praga1 zł']);
    });

    it('scales bars to the largest value', () => {
        const wrapper = mount(BarChart, { props: { title: 'Przychód', rows } });
        const widths = wrapper.findAll('.hbar-fill').map((r) => r.attributes('style'));

        expect(widths).toEqual(['width: 100%;', 'width: 33.33%;']);
    });
});
