/*
 * dbo.usp_Update_Darta_SEBON
 * ---------------------------------------------------------------------------
 * Saves the edit screen of one Darta record. Editable fields are the ones the
 * screen lets the user change: पत्र संख्या, पत्र मिति, office and विषय.
 * दर्ता मिति, the fiscal year, DARTA_NUMBER, darta_user_id (the creator) and
 * createon are not changed (the screen shows "Darta Miti cannot be modified").
 * The existing trigger trg_Darta_SEBON_Update writes the audit row.
 *
 * @RowHash is the value usp_Get_Darta_For_Edit_SEBON returned when the screen
 * was opened. If the record has changed since then, the save is refused.
 * If nothing changed, nothing is written and @Rows_Affected is 0.
 *
 * ACID:
 *   Atomicity   - one transaction, SET XACT_ABORT ON; the UPDATE and its audit
 *                 trigger row commit together or not at all.
 *   Consistency - all checks run before the UPDATE; any failure THROWs and
 *                 nothing is written.
 *   Isolation   - the record is read WITH (UPDLOCK, HOLDLOCK) and its RowHash
 *                 re-checked under that lock (no lost updates); the office row
 *                 is read WITH (HOLDLOCK).
 *   Durability  - the change exists only once COMMIT succeeds.
 *
 * Error numbers:
 *   50301  पत्र संख्या is empty.
 *   50302  पत्र संख्या is longer than 255 characters.
 *   50303  पत्र मिति is empty.
 *   50304  पत्र मिति is after दर्ता मिति.
 *   50306  विषय is empty.
 *   50307  विषय is longer than 500 characters.
 *   50308  The office does not exist.
 *   50310  The Darta record does not exist.
 *   50311  The record was changed by someone else after the screen was opened.
 *   50312  RowHash was not supplied.
 *   50313  The update did not affect exactly one row.
 */
CREATE PROCEDURE dbo.usp_Update_Darta_SEBON
    @Darta_SEBON_ID       INT,
    @DARTA_PATRA_SANKHYA  NVARCHAR(4000),
    @DARTA_PATRA_MITI     DATE,
    @OfficeList_id        INT,
    @darta_subject        NVARCHAR(4000),
    @RowHash              VARCHAR(64),
    @Rows_Affected        INT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    SET @Rows_Affected = 0;

    BEGIN TRY
        BEGIN TRANSACTION;

        DECLARE @cur_fiscal_year_master_id INT,
                @cur_DARTA_NUMBER          INT,
                @cur_DARTA_MITI            DATE,
                @cur_DARTA_PATRA_SANKHYA   NVARCHAR(255),
                @cur_DARTA_PATRA_MITI      DATE,
                @cur_OfficeList_id         INT,
                @cur_darta_subject         NVARCHAR(500),
                @found                     INT;

        -- ── Lock the record and re-check it has not changed ──────────────────
        SELECT @cur_fiscal_year_master_id = fiscal_year_master_id,
               @cur_DARTA_NUMBER          = DARTA_NUMBER,
               @cur_DARTA_MITI            = DARTA_MITI,
               @cur_DARTA_PATRA_SANKHYA   = DARTA_PATRA_SANKHYA,
               @cur_DARTA_PATRA_MITI      = DARTA_PATRA_MITI,
               @cur_OfficeList_id         = OfficeList_id,
               @cur_darta_subject         = darta_subject
        FROM   dbo.Darta_SEBON WITH (UPDLOCK, HOLDLOCK)
        WHERE  Darta_SEBON_ID = @Darta_SEBON_ID;

        SET @found = @@ROWCOUNT;

        IF @found = 0
            THROW 50310, N'This Darta record was not found. It may have been removed. No changes were made.', 1;

        IF NULLIF(LTRIM(RTRIM(@RowHash)), '') IS NULL
            THROW 50312, N'The edit form is incomplete. Please open the record again and retry.', 1;

        IF dbo.fn_Get_Darta_Edit_Hash(@cur_fiscal_year_master_id, @cur_DARTA_NUMBER, @cur_DARTA_MITI,
                                      @cur_DARTA_PATRA_SANKHYA, @cur_DARTA_PATRA_MITI,
                                      @cur_OfficeList_id, @cur_darta_subject)
           <> UPPER(LTRIM(RTRIM(@RowHash)))
            THROW 50311, N'Someone else changed this Darta record after you opened it. Please open it again to see the latest values. No changes were made.', 1;

        -- ── Validate the new values ──────────────────────────────────────────
        IF NULLIF(LTRIM(RTRIM(@DARTA_PATRA_SANKHYA)), N'') IS NULL
            THROW 50301, N'पत्र संख्या (Patra Sankhya) is required.', 1;

        IF DATALENGTH(@DARTA_PATRA_SANKHYA) / 2 > 255
            THROW 50302, N'पत्र संख्या (Patra Sankhya) must be 255 characters or fewer.', 1;

        IF @DARTA_PATRA_MITI IS NULL
            THROW 50303, N'पत्र मिति (Patra Miti) is required.', 1;

        IF @DARTA_PATRA_MITI > @cur_DARTA_MITI
            THROW 50304, N'पत्र मिति cannot be after दर्ता मिति.', 1;

        IF NULLIF(LTRIM(RTRIM(@darta_subject)), N'') IS NULL
            THROW 50306, N'विषय (Subject) is required.', 1;

        IF DATALENGTH(@darta_subject) / 2 > 500
            THROW 50307, N'विषय (Subject) must be 500 characters or fewer.', 1;

        IF @OfficeList_id IS NULL
           OR NOT EXISTS (SELECT 1 FROM dbo.OfficeList WITH (HOLDLOCK)
                          WHERE OfficeList_id = @OfficeList_id)
            THROW 50308, N'The selected office was not found. Please select the office again.', 1;

        -- ── Nothing changed: write nothing ───────────────────────────────────
        IF dbo.fn_Get_Darta_Edit_Hash(@cur_fiscal_year_master_id, @cur_DARTA_NUMBER, @cur_DARTA_MITI,
                                      @DARTA_PATRA_SANKHYA, @DARTA_PATRA_MITI,
                                      @OfficeList_id, @darta_subject)
           = dbo.fn_Get_Darta_Edit_Hash(@cur_fiscal_year_master_id, @cur_DARTA_NUMBER, @cur_DARTA_MITI,
                                        @cur_DARTA_PATRA_SANKHYA, @cur_DARTA_PATRA_MITI,
                                        @cur_OfficeList_id, @cur_darta_subject)
        BEGIN
            COMMIT TRANSACTION;
            RETURN;
        END

        -- ── Write ────────────────────────────────────────────────────────────
        UPDATE dbo.Darta_SEBON
        SET    DARTA_PATRA_SANKHYA = @DARTA_PATRA_SANKHYA,
               DARTA_PATRA_MITI    = @DARTA_PATRA_MITI,
               OfficeList_id       = @OfficeList_id,
               darta_subject       = @darta_subject
        WHERE  Darta_SEBON_ID = @Darta_SEBON_ID;

        SET @Rows_Affected = @@ROWCOUNT;

        IF @Rows_Affected <> 1
            THROW 50313, N'The Darta record could not be updated. No changes were made.', 1;

        COMMIT TRANSACTION;
    END TRY
    BEGIN CATCH
        IF XACT_STATE() <> 0 ROLLBACK TRANSACTION;
        SET @Rows_Affected = 0;
        THROW;
    END CATCH
END
