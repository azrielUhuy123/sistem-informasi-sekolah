<style>
    .card.shadow {
        border: none;
        border-radius: 24px;
        overflow: hidden;
    }

    .card-header {
        border-bottom: none;
    }

    .card-body {
        padding: 1.5rem 1.25rem;
    }

    .flow-wizard {
        position: relative;
        width: 100%;
        padding: 1.5rem 1.25rem;
        padding-top: 1.5rem;
    }

    .flow-wizard-step {
        position: static;
    }

    .flow-wizard-indicator {
        position: absolute;
        top: 0;
        left: var(--wizard-step-center);
        z-index: 2;
        display: grid;
        width: 0.75rem;
        height: 0.75rem;
        place-items: center;
        transform: translateX(-50%);
        background: #fff;
        font-size: 0.75rem;
        line-height: 1;
        color: #5b636e;
    }

    .flow-wizard-connector {
        position: absolute;
        top: 0.375rem;
        left: var(--wizard-connector-start);
        z-index: 1;
        width: var(--wizard-connector-width);
        height: 2px;
        background: #d3d8df;
        opacity: 0.7;
    }

    .flow-wizard-step-content[hidden] {
        display: none;
    }

    .flow-wizard-panel {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .flow-wizard-panel > div:last-child {
        width: 100%;
        text-align: center;
    }

    .flow-wizard-image,
    .flow-wizard-video {
        display: grid;
        min-height: 12rem;
        place-items: center;
        border: 1px dashed #adb5bd;
        border-radius: 0.5rem;
        background: #f8f9fa;
        color: #6c757d;
        text-align: center;
    }

    .flow-wizard-image img,
    .flow-wizard-video video {
        display: block;
        width: 100%;
        height: 100%;
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        border-radius: 0.5rem;
    }

    .flow-wizard-navigation {
        display: flex;
        justify-content: space-between;
        gap: 0.75rem;
        margin-top: 1.5rem;
    }

    .flow-wizard-preparation {
        width: 100%;
        max-width: 850px;
        margin: 0 auto;
    }

    .preparation-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .preparation-item {
        padding: 1rem 1.25rem;
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 0.75rem;
        text-align: left;
    }

    .preparation-item h5 {
        margin: 0 0 0.4rem;
        font-size: 1rem;
        font-weight: 600;
        color: #495057;
        text-align: left;
    }

    .preparation-item p {
        margin: 0;
        color: #6c757d;
        line-height: 1.6;
        font-size: 0.95rem;
        text-align: left;
    }

    .tittle-left {
        width: 45%;
        padding: 55px 50px;
    }

    .tittle-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px;
    }

    .tittle-logo {
        width: 60px;
    }

    .tittle-school {
        color: #0881c7;
        font-size: 14px;
        line-height: 1.2;
    }

    .tittle-school span {
        margin-bottom: 6px;
        font-size: 26px;
        font-weight: 600;
    }

    .ppdb-warning-modal .modal-content {
        border-radius: 24px;
        box-shadow: 0 18px 50px rgba(13, 110, 253, .18);
    }

    .ppdb-warning-modal .modal-header {
        border-bottom: 1px solid #e9f0f8;
    }

    .ppdb-warning-modal .modal-title {
        color: #17416e;
    }

    .ppdb-warning-modal .ppdb-warning-list {
        padding-left: 1.25rem;
    }

    .ppdb-warning-modal .ppdb-warning-list li {
        margin-bottom: .65rem;
    }

    .ppdb-warning-modal .ppdb-email-note {
        background: #f0f7ff;
        border-left: 4px solid #0d6efd;
        color: #17416e;
    }

    .ppdb-warning-modal .form-check-input:checked {
        background-color: #0d6efd;
        border-color: #0d6efd;
    }

    @media (max-width: 768px) {
        .tittle-left {
            width: 100%;
            padding: 36px 24px;
        }

        .tittle-logo {
            margin-bottom: 18px;
        }

        .tittle-school {
            font-size: 13px;
        }

        .tittle-school h2 {
            font-size: 24px;
        }
    }

    @media (max-width: 575.98px) {
        .card-body {
            padding: 1.25rem 0.75rem;
        }

        .flow-wizard {
            padding-top: 3rem;
        }

        .flow-wizard-indicator {
            width: 2.125rem;
            height: 2.125rem;
        }

        .flow-wizard-connector {
            display: none;
        }

        .flow-wizard-panel {
            grid-template-columns: minmax(0, 1fr);
        }

        .flow-wizard-image {
            min-height: 9rem;
        }
    }
</style>
