import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import StatusBadge from '@/Components/StatusBadge.vue';

describe('StatusBadge', () => {
    it('always shows the status as text, colour only supports it', () => {
        const wrapper = mount(StatusBadge, { props: { status: 'no_show', label: 'Nieobecność' } });

        expect(wrapper.text()).toBe('Nieobecność');
        expect(wrapper.classes()).toContain('badge-no_show');
    });
});
