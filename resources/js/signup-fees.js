/**
 * Live fee totals on the membership and event registration forms.
 *
 * Adds the membership fee (from the checked plan, or a fixed amount for members whose
 * membership is still unpaid), the registration fee and the guest fees into one total.
 */
const formatBdt = (amount) => amount.toLocaleString('en-US');

/**
 * Shows the checked membership plan's price wherever the form has a [data-plan-total].
 */
function initPlanTotals(root) {
    const forms = new Set([...root.querySelectorAll('[data-plan-total]')].map((total) => total.closest('form')).filter(Boolean));

    forms.forEach((form) => {
        const update = () => {
            const plan = form.querySelector('input[name="membership_plan_id"]:checked');
            const price = Number(plan?.dataset.planPrice) || 0;

            form.querySelectorAll('[data-plan-total]').forEach((total) => {
                total.textContent = formatBdt(price);
            });
        };

        form.addEventListener('change', update);
        update();
    });
}

export function initSignupFees(root = document) {
    initPlanTotals(root);

    root.querySelectorAll('[data-fee-summary]').forEach((summary) => {
        const form = summary.closest('form');

        if (!form) {
            return;
        }

        const memberFee = Number(summary.dataset.memberFee) || 0;
        const guestFee = Number(summary.dataset.guestFee) || 0;
        const fixedMembershipFee = summary.dataset.membershipFee;
        const guestsSelect = form.querySelector('select[name="guests"]');
        const membershipRow = summary.querySelector('[data-fee-row="membership"]');
        const membershipLabel = summary.querySelector('[data-fee-label="membership"]');
        const membershipAmount = summary.querySelector('[data-fee-amount="membership"]');
        const guestsCount = summary.querySelector('[data-fee-guests]');
        const guestsAmount = summary.querySelector('[data-fee-amount="guests"]');
        const total = summary.querySelector('[data-fee-total]');

        const update = () => {
            let membershipFee = Number(fixedMembershipFee) || 0;

            if (fixedMembershipFee === undefined) {
                const plan = form.querySelector('input[name="membership_plan_id"]:checked');
                membershipFee = Number(plan?.dataset.planPrice) || 0;

                if (plan) {
                    membershipLabel.textContent = `${plan.dataset.planName} membership`;
                }
            }

            const guests = Number(guestsSelect?.value) || 0;

            membershipRow.classList.toggle('hidden', membershipFee === 0);
            membershipAmount.textContent = formatBdt(membershipFee);

            if (guestsCount) {
                guestsCount.textContent = guests;
                guestsAmount.textContent = formatBdt(guests * guestFee);
            }

            total.textContent = formatBdt(membershipFee + memberFee + guests * guestFee);
        };

        form.addEventListener('change', update);
        update();
    });
}
